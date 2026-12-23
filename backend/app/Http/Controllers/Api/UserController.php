<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with('roles')->orderBy('id', 'desc');

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleSlug = $request->string('role')->trim()->toString()) {
            $query->whereHas('roles', fn ($q) => $q->where('slug', $roleSlug));
        }

        $users = $query->paginate(15);

        return response()->json($users);
    }

    public function roles(): JsonResponse
    {
        return response()->json([
            'roles' => Role::orderBy('id')->get(['id', 'name', 'slug', 'description']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $user = DB::transaction(function () use ($validated, $request) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $user->roles()->sync($validated['role_ids']);
            $user->load('roles');

            AuditLogger::log(
                action: 'user.created',
                userId: $request->user()->id,
                auditableType: User::class,
                auditableId: $user->id,
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'roles' => $user->roleSlugs(),
                ],
                request: $request
            );

            return $user;
        });

        return response()->json(['user' => $user], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'role_ids' => ['sometimes', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        if (isset($validated['is_active']) && ! $validated['is_active'] && $user->id === $request->user()->id) {
            return response()->json([
                'message' => 'You cannot deactivate your own account.',
            ], 422);
        }

        $user->load('roles');
        $oldSnapshot = [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'roles' => $user->roleSlugs(),
        ];

        DB::transaction(function () use ($user, $validated, $oldSnapshot, $request) {
            $updateData = collect($validated)->only(['name', 'email', 'phone', 'is_active'])->toArray();
            if (! empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }

            $user->update($updateData);

            if (array_key_exists('role_ids', $validated)) {
                $user->roles()->sync($validated['role_ids']);
            }

            $user->load('roles');

            AuditLogger::log(
                action: 'user.updated',
                userId: $request->user()->id,
                auditableType: User::class,
                auditableId: $user->id,
                oldValues: $oldSnapshot,
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'roles' => $user->roleSlugs(),
                ],
                request: $request
            );
        });

        return response()->json(['user' => $user->fresh('roles')]);
    }
}
