<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Contact;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Client::query()
            ->with(['owner:id,name'])
            ->withCount(['contacts', 'communications', 'documents']);

        $archived = $request->string('archived')->toString();
        if ($archived === 'only') {
            $query->onlyTrashed();
        } elseif ($archived === 'with') {
            $query->withTrashed();
        }

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('business_id', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($type = $request->string('type')->trim()->toString()) {
            $query->where('type', $type);
        }

        if ($ownerId = $request->integer('owner_id')) {
            $query->where('owner_id', $ownerId);
        }

        $allowedSorts = ['name', 'created_at', 'status', 'city'];
        $sortBy = in_array($request->string('sort_by')->toString(), $allowedSorts, true)
            ? $request->string('sort_by')->toString()
            : 'created_at';
        $sortDir = $request->string('sort_dir')->toString() === 'asc' ? 'asc' : 'desc';

        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        return response()->json(
            $query->orderBy($sortBy, $sortDir)->paginate($perPage)
        );
    }

    public function owners(): JsonResponse
    {
        $owners = User::where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('slug', [
                Role::ADMIN,
                Role::SALES_MANAGER,
                Role::PROJECT_MANAGER,
            ]))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return response()->json(['owners' => $owners]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in([Client::TYPE_INDIVIDUAL, Client::TYPE_BUSINESS])],
            'business_id' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in([Client::STATUS_POTENTIAL, Client::STATUS_ACTIVE, Client::STATUS_INACTIVE])],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
            'primary_contact' => ['nullable', 'array'],
            'primary_contact.name' => ['required_with:primary_contact', 'string', 'max:255'],
            'primary_contact.role' => ['nullable', 'string', 'max:100'],
            'primary_contact.email' => ['nullable', 'email', 'max:255'],
            'primary_contact.phone' => ['nullable', 'string', 'max:30'],
        ]);

        $client = DB::transaction(function () use ($validated, $request) {
            $client = Client::create([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'business_id' => $validated['business_id'] ?? null,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'country' => $validated['country'] ?? 'Kosovo',
                'status' => $validated['status'] ?? Client::STATUS_POTENTIAL,
                'owner_id' => $validated['owner_id'] ?? $request->user()->id,
                'notes' => $validated['notes'] ?? null,
            ]);

            if (! empty($validated['primary_contact']['name'])) {
                Contact::create([
                    'client_id' => $client->id,
                    'name' => $validated['primary_contact']['name'],
                    'role' => $validated['primary_contact']['role'] ?? null,
                    'email' => $validated['primary_contact']['email'] ?? null,
                    'phone' => $validated['primary_contact']['phone'] ?? null,
                    'is_primary' => true,
                ]);
            }

            AuditLogger::log(
                action: 'client.created',
                userId: $request->user()->id,
                auditableType: Client::class,
                auditableId: $client->id,
                newValues: ['name' => $client->name, 'type' => $client->type, 'status' => $client->status],
                request: $request
            );

            return $client;
        });

        return response()->json([
            'client' => $client->load(['owner:id,name', 'contacts']),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $client = Client::withTrashed()
            ->with([
                'owner:id,name,email',
                'contacts',
                'communications.author:id,name',
                'documents.uploader:id,name',
            ])
            ->findOrFail($id);

        return response()->json(['client' => $client]);
    }

    public function update(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', Rule::in([Client::TYPE_INDIVIDUAL, Client::TYPE_BUSINESS])],
            'business_id' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'required', Rule::in([Client::STATUS_POTENTIAL, Client::STATUS_ACTIVE, Client::STATUS_INACTIVE])],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $oldValues = $client->only(['name', 'type', 'status', 'owner_id', 'email', 'phone']);
        $client->update($validated);

        AuditLogger::log(
            action: 'client.updated',
            userId: $request->user()->id,
            auditableType: Client::class,
            auditableId: $client->id,
            oldValues: $oldValues,
            newValues: $client->only(['name', 'type', 'status', 'owner_id', 'email', 'phone']),
            request: $request
        );

        return response()->json([
            'client' => $client->fresh(['owner:id,name', 'contacts']),
        ]);
    }

    public function destroy(Request $request, Client $client): JsonResponse
    {
        $client->delete();

        AuditLogger::log(
            action: 'client.archived',
            userId: $request->user()->id,
            auditableType: Client::class,
            auditableId: $client->id,
            oldValues: ['name' => $client->name],
            request: $request
        );

        return response()->json(['message' => 'Client archived successfully.']);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $client = Client::onlyTrashed()->findOrFail($id);
        $client->restore();

        AuditLogger::log(
            action: 'client.restored',
            userId: $request->user()->id,
            auditableType: Client::class,
            auditableId: $client->id,
            newValues: ['name' => $client->name],
            request: $request
        );

        return response()->json([
            'client' => $client->fresh(['owner:id,name', 'contacts']),
        ]);
    }
}
