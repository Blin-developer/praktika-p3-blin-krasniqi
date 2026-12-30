<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\ContractHistory;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContractController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Contract::with(['client:id,name', 'owner:id,name', 'quotation:id,quotation_number'])
            ->orderByDesc('id');

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('contract_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($clientId = $request->integer('client_id')) {
            $query->where('client_id', $clientId);
        }

        if ($request->boolean('expiring_soon')) {
            $query->where('status', Contract::STATUS_ACTIVE)
                ->whereNotNull('end_date')
                ->whereBetween('end_date', [today(), today()->addDays(30)]);
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        return response()->json($query->paginate($perPage));
    }

    public function show(Request $request, Contract $contract): JsonResponse
    {
        $user = $request->user()->loadMissing('roles');
        $contract->load(['client:id,name,email,phone,user_id', 'quotation:id,quotation_number', 'owner:id,name', 'history.user:id,name']);

        if ($user->hasRole(Role::CLIENT)) {
            abort_if($contract->client?->user_id !== $user->id || ! $contract->is_visible_to_client, 403, 'Forbidden.');
        }

        return response()->json(['contract' => $contract]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'quotation_id' => ['nullable', 'integer', 'exists:quotations,id'],
            'title' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'value' => ['required', 'numeric', 'min:0'],
            'services_summary' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in([Contract::STATUS_DRAFT, Contract::STATUS_ACTIVE, Contract::STATUS_COMPLETED, Contract::STATUS_CANCELLED])],
            'is_visible_to_client' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $contract = DB::transaction(function () use ($validated, $request) {
            $year = now()->format('Y');
            $prefix = "CNT-{$year}-";
            $last = Contract::where('contract_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('contract_number');
            $seq = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int) $m[1]) + 1 : 1;
            $contractNumber = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $status = $validated['status'] ?? Contract::STATUS_DRAFT;

            $contract = Contract::create([
                'contract_number' => $contractNumber,
                'client_id' => $validated['client_id'],
                'quotation_id' => $validated['quotation_id'] ?? null,
                'owner_id' => $request->user()->id,
                'title' => $validated['title'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'] ?? null,
                'value' => $validated['value'],
                'services_summary' => $validated['services_summary'] ?? null,
                'status' => $status,
                'is_visible_to_client' => (bool) ($validated['is_visible_to_client'] ?? false),
                'notes' => $validated['notes'] ?? null,
            ]);

            ContractHistory::create([
                'contract_id' => $contract->id,
                'user_id' => $request->user()->id,
                'from_status' => null,
                'to_status' => $status,
                'comment' => 'Kontrata u krijua.',
                'created_at' => now('UTC'),
            ]);

            AuditLogger::log(
                action: 'contract.created',
                userId: $request->user()->id,
                auditableType: Contract::class,
                auditableId: $contract->id,
                newValues: ['contract_number' => $contract->contract_number, 'status' => $status],
                request: $request
            );

            return $contract;
        });

        return response()->json(['contract' => $contract->load(['client:id,name', 'owner:id,name'])], 201);
    }

    public function update(Request $request, Contract $contract): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['nullable', 'date'],
            'value' => ['sometimes', 'required', 'numeric', 'min:0'],
            'services_summary' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in([Contract::STATUS_DRAFT, Contract::STATUS_ACTIVE, Contract::STATUS_COMPLETED, Contract::STATUS_CANCELLED])],
            'is_visible_to_client' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string'],
            'status_comment' => ['nullable', 'string', 'max:500'],
        ]);

        $oldStatus = $contract->status;

        DB::transaction(function () use ($contract, $validated, $oldStatus, $request) {
            $data = collect($validated)->except('status_comment')->toArray();
            $contract->update($data);

            if (isset($validated['status']) && $validated['status'] !== $oldStatus) {
                ContractHistory::create([
                    'contract_id' => $contract->id,
                    'user_id' => $request->user()->id,
                    'from_status' => $oldStatus,
                    'to_status' => $validated['status'],
                    'comment' => $validated['status_comment'] ?? 'Statusi u përditësua.',
                    'created_at' => now('UTC'),
                ]);

                AuditLogger::log(
                    action: 'contract.status_changed',
                    userId: $request->user()->id,
                    auditableType: Contract::class,
                    auditableId: $contract->id,
                    oldValues: ['status' => $oldStatus],
                    newValues: ['status' => $validated['status']],
                    request: $request
                );
            }
        });

        return response()->json(['contract' => $contract->fresh(['client:id,name', 'owner:id,name', 'history.user:id,name'])]);
    }

    public function uploadDocument(Request $request, Contract $contract): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $file = $request->file('file');
        if ($contract->document_path && Storage::disk('local')->exists($contract->document_path)) {
            Storage::disk('local')->delete($contract->document_path);
        }

        $path = $file->store("contracts/{$contract->id}", 'local');
        $contract->update([
            'document_path' => $path,
            'document_original_name' => $file->getClientOriginalName(),
        ]);

        return response()->json(['contract' => $contract->fresh()]);
    }

    public function downloadDocument(Request $request, Contract $contract): StreamedResponse
    {
        $user = $request->user()->loadMissing('roles');
        if ($user->hasRole(Role::CLIENT)) {
            $contract->loadMissing('client');
            abort_if($contract->client?->user_id !== $user->id || ! $contract->is_visible_to_client, 403, 'Forbidden.');
        }

        abort_unless($contract->document_path && Storage::disk('local')->exists($contract->document_path), 404, 'Document not found.');

        return Storage::disk('local')->download($contract->document_path, $contract->document_original_name ?? "{$contract->contract_number}.pdf");
    }
}
