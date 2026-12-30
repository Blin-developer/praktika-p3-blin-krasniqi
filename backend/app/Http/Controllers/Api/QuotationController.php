<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\ProductService;
use App\Models\Quotation;
use App\Models\QuotationHistory;
use App\Models\Role;
use App\Services\AuditLogger;
use App\Services\DocumentCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Quotation::with(['client:id,name', 'contact:id,name', 'creator:id,name'])
            ->orderByDesc('id');

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('quotation_number', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($clientId = $request->integer('client_id')) {
            $query->where('client_id', $clientId);
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        return response()->json($query->paginate($perPage));
    }

    public function show(Request $request, Quotation $quotation): JsonResponse
    {
        $user = $request->user()->loadMissing('roles');
        $quotation->load(['client:id,name,email,phone,address,city,country,user_id', 'contact:id,name,email,phone,role', 'creator:id,name', 'decider:id,name', 'items', 'history.user:id,name']);

        if ($user->hasRole(Role::CLIENT)) {
            abort_if($quotation->client?->user_id !== $user->id || $quotation->status === Quotation::STATUS_DRAFT, 403, 'Forbidden.');
        }

        return response()->json(['quotation' => $quotation]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateQuotation($request);
        $preparedItems = $this->resolveCatalogItems($validated['items']);
        $calc = DocumentCalculator::calculate($preparedItems, $validated['discount_percent'] ?? 0);

        $quotation = DB::transaction(function () use ($validated, $calc, $request) {
            $year = now()->format('Y');
            $nextNumber = $this->nextQuotationNumber($year);

            $quotation = Quotation::create([
                'quotation_number' => $nextNumber,
                'version' => 1,
                'client_id' => $validated['client_id'],
                'contact_id' => $validated['contact_id'] ?? null,
                'created_by' => $request->user()->id,
                'issue_date' => $validated['issue_date'],
                'valid_until' => $validated['valid_until'],
                'status' => Quotation::STATUS_DRAFT,
                'discount_percent' => $validated['discount_percent'] ?? 0,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'net_total' => $calc['net_total'],
                'tax_total' => $calc['tax_total'],
                'total' => $calc['total'],
                'terms' => $validated['terms'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($calc['items'] as $line) {
                $quotation->items()->create($line);
            }

            QuotationHistory::create([
                'quotation_id' => $quotation->id,
                'user_id' => $request->user()->id,
                'action' => 'created',
                'from_status' => null,
                'to_status' => Quotation::STATUS_DRAFT,
                'comment' => 'Oferta u krijua si draft.',
                'created_at' => now('UTC'),
            ]);

            AuditLogger::log(
                action: 'quotation.created',
                userId: $request->user()->id,
                auditableType: Quotation::class,
                auditableId: $quotation->id,
                newValues: ['quotation_number' => $quotation->quotation_number, 'total' => $quotation->total],
                request: $request
            );

            return $quotation;
        });

        return response()->json([
            'quotation' => $quotation->load(['client:id,name', 'contact:id,name', 'items']),
        ], 201);
    }

    public function update(Request $request, Quotation $quotation): JsonResponse
    {
        if ($quotation->status !== Quotation::STATUS_DRAFT) {
            return response()->json([
                'message' => 'Only draft quotations can be edited directly. Create a new version instead.',
            ], 422);
        }

        $validated = $this->validateQuotation($request);
        $preparedItems = $this->resolveCatalogItems($validated['items']);
        $calc = DocumentCalculator::calculate($preparedItems, $validated['discount_percent'] ?? 0);

        DB::transaction(function () use ($quotation, $validated, $calc, $request) {
            $quotation->update([
                'client_id' => $validated['client_id'],
                'contact_id' => $validated['contact_id'] ?? null,
                'issue_date' => $validated['issue_date'],
                'valid_until' => $validated['valid_until'],
                'discount_percent' => $validated['discount_percent'] ?? 0,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'net_total' => $calc['net_total'],
                'tax_total' => $calc['tax_total'],
                'total' => $calc['total'],
                'terms' => $validated['terms'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $quotation->items()->delete();
            foreach ($calc['items'] as $line) {
                $quotation->items()->create($line);
            }

            QuotationHistory::create([
                'quotation_id' => $quotation->id,
                'user_id' => $request->user()->id,
                'action' => 'updated',
                'from_status' => Quotation::STATUS_DRAFT,
                'to_status' => Quotation::STATUS_DRAFT,
                'comment' => 'Draft-i u përditësua.',
                'created_at' => now('UTC'),
            ]);
        });

        return response()->json([
            'quotation' => $quotation->fresh(['client:id,name', 'contact:id,name', 'items', 'history.user:id,name']),
        ]);
    }

    public function send(Request $request, Quotation $quotation): JsonResponse
    {
        if ($quotation->status !== Quotation::STATUS_DRAFT) {
            return response()->json(['message' => 'Only draft quotations can be sent.'], 422);
        }

        if ($quotation->items()->count() === 0) {
            return response()->json(['message' => 'Quotation must have at least one item before sending.'], 422);
        }

        DB::transaction(function () use ($quotation, $request) {
            $quotation->update([
                'status' => Quotation::STATUS_SENT,
                'sent_at' => now('UTC'),
            ]);

            QuotationHistory::create([
                'quotation_id' => $quotation->id,
                'user_id' => $request->user()->id,
                'action' => 'sent',
                'from_status' => Quotation::STATUS_DRAFT,
                'to_status' => Quotation::STATUS_SENT,
                'comment' => 'Oferta u dërgua te klienti.',
                'created_at' => now('UTC'),
            ]);

            AuditLogger::log(
                action: 'quotation.sent',
                userId: $request->user()->id,
                auditableType: Quotation::class,
                auditableId: $quotation->id,
                newValues: ['quotation_number' => $quotation->quotation_number],
                request: $request
            );
        });

        return response()->json(['quotation' => $quotation->fresh(['items', 'history.user:id,name'])]);
    }

    public function approve(Request $request, Quotation $quotation): JsonResponse
    {
        $this->authorizeDecision($request, $quotation);

        if ($quotation->status !== Quotation::STATUS_SENT) {
            return response()->json(['message' => 'Only sent quotations can be approved.'], 422);
        }

        if ($quotation->isExpired()) {
            return response()->json(['message' => 'Expired quotations cannot be approved.'], 422);
        }

        DB::transaction(function () use ($quotation, $request) {
            $quotation->update([
                'status' => Quotation::STATUS_APPROVED,
                'decided_at' => now('UTC'),
                'decided_by' => $request->user()->id,
            ]);

            QuotationHistory::create([
                'quotation_id' => $quotation->id,
                'user_id' => $request->user()->id,
                'action' => 'approved',
                'from_status' => Quotation::STATUS_SENT,
                'to_status' => Quotation::STATUS_APPROVED,
                'comment' => 'Oferta u aprovua.',
                'created_at' => now('UTC'),
            ]);

            AuditLogger::log(
                action: 'quotation.approved',
                userId: $request->user()->id,
                auditableType: Quotation::class,
                auditableId: $quotation->id,
                newValues: ['quotation_number' => $quotation->quotation_number],
                request: $request
            );
        });

        return response()->json(['quotation' => $quotation->fresh(['items', 'history.user:id,name'])]);
    }

    public function reject(Request $request, Quotation $quotation): JsonResponse
    {
        $this->authorizeDecision($request, $quotation);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($quotation->status !== Quotation::STATUS_SENT) {
            return response()->json(['message' => 'Only sent quotations can be rejected.'], 422);
        }

        if ($quotation->isExpired()) {
            return response()->json(['message' => 'Expired quotations cannot be rejected.'], 422);
        }

        DB::transaction(function () use ($quotation, $validated, $request) {
            $quotation->update([
                'status' => Quotation::STATUS_REJECTED,
                'decided_at' => now('UTC'),
                'decided_by' => $request->user()->id,
                'rejection_reason' => $validated['reason'],
            ]);

            QuotationHistory::create([
                'quotation_id' => $quotation->id,
                'user_id' => $request->user()->id,
                'action' => 'rejected',
                'from_status' => Quotation::STATUS_SENT,
                'to_status' => Quotation::STATUS_REJECTED,
                'comment' => $validated['reason'],
                'created_at' => now('UTC'),
            ]);

            AuditLogger::log(
                action: 'quotation.rejected',
                userId: $request->user()->id,
                auditableType: Quotation::class,
                auditableId: $quotation->id,
                newValues: ['reason' => $validated['reason']],
                request: $request
            );
        });

        return response()->json(['quotation' => $quotation->fresh(['items', 'history.user:id,name'])]);
    }

    public function newVersion(Request $request, Quotation $quotation): JsonResponse
    {
        $quotation->load('items');

        $newQuotation = DB::transaction(function () use ($quotation, $request) {
            $year = now()->format('Y');
            $nextNumber = $this->nextQuotationNumber($year);

            $clone = Quotation::create([
                'quotation_number' => $nextNumber,
                'version' => $quotation->version + 1,
                'parent_quotation_id' => $quotation->id,
                'client_id' => $quotation->client_id,
                'contact_id' => $quotation->contact_id,
                'created_by' => $request->user()->id,
                'issue_date' => now()->toDateString(),
                'valid_until' => now()->addDays(15)->toDateString(),
                'status' => Quotation::STATUS_DRAFT,
                'discount_percent' => $quotation->discount_percent,
                'subtotal' => $quotation->subtotal,
                'discount_amount' => $quotation->discount_amount,
                'net_total' => $quotation->net_total,
                'tax_total' => $quotation->tax_total,
                'total' => $quotation->total,
                'terms' => $quotation->terms,
                'notes' => $quotation->notes,
            ]);

            foreach ($quotation->items as $item) {
                $clone->items()->create($item->only([
                    'product_service_id', 'item_code', 'name', 'description', 'unit',
                    'quantity', 'unit_price', 'discount_percent', 'tax_rate',
                    'line_subtotal', 'line_discount', 'line_net', 'line_tax', 'line_total', 'sort_order',
                ]));
            }

            QuotationHistory::create([
                'quotation_id' => $clone->id,
                'user_id' => $request->user()->id,
                'action' => 'versioned',
                'from_status' => $quotation->status,
                'to_status' => Quotation::STATUS_DRAFT,
                'comment' => "Version i ri nga {$quotation->quotation_number}.",
                'created_at' => now('UTC'),
            ]);

            return $clone;
        });

        return response()->json(['quotation' => $newQuotation->load('items')], 201);
    }

    public function convertToInvoice(Request $request, Quotation $quotation): JsonResponse
    {
        if ($quotation->status !== Quotation::STATUS_APPROVED) {
            return response()->json([
                'message' => 'Only approved quotations can be converted to an invoice.',
            ], 422);
        }

        // Idempotent conversion (T06): return existing non-cancelled invoice if already converted
        $existing = Invoice::where('quotation_id', $quotation->id)
            ->where('status', '!=', Invoice::STATUS_CANCELLED)
            ->with(['client:id,name', 'items'])
            ->first();

        if ($existing) {
            return response()->json([
                'invoice' => $existing,
                'already_existed' => true,
            ]);
        }

        $quotation->load('items');

        $invoice = DB::transaction(function () use ($quotation, $request) {
            $invoice = Invoice::create([
                'invoice_number' => null,
                'client_id' => $quotation->client_id,
                'quotation_id' => $quotation->id,
                'created_by' => $request->user()->id,
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(15)->toDateString(),
                'status' => Invoice::STATUS_DRAFT,
                'payment_status' => Invoice::PAYMENT_UNPAID,
                'discount_percent' => $quotation->discount_percent,
                'subtotal' => $quotation->subtotal,
                'discount_amount' => $quotation->discount_amount,
                'net_total' => $quotation->net_total,
                'tax_total' => $quotation->tax_total,
                'total' => $quotation->total,
                'paid_amount' => '0.00',
                'balance_due' => $quotation->total,
                'terms' => $quotation->terms,
                'notes' => $quotation->notes,
            ]);

            foreach ($quotation->items as $item) {
                $invoice->items()->create($item->only([
                    'product_service_id', 'item_code', 'name', 'description', 'unit',
                    'quantity', 'unit_price', 'discount_percent', 'tax_rate',
                    'line_subtotal', 'line_discount', 'line_net', 'line_tax', 'line_total', 'sort_order',
                ]));
            }

            AuditLogger::log(
                action: 'quotation.converted_to_invoice',
                userId: $request->user()->id,
                auditableType: Invoice::class,
                auditableId: $invoice->id,
                newValues: ['quotation_id' => $quotation->id, 'quotation_number' => $quotation->quotation_number],
                request: $request
            );

            return $invoice;
        });

        return response()->json([
            'invoice' => $invoice->load(['client:id,name', 'items']),
            'already_existed' => false,
        ], 201);
    }

    public function pdf(Request $request, Quotation $quotation): Response
    {
        $user = $request->user()->loadMissing('roles');
        $quotation->load(['client', 'contact', 'items']);

        if ($user->hasRole(Role::CLIENT)) {
            abort_if($quotation->client?->user_id !== $user->id || $quotation->status === Quotation::STATUS_DRAFT, 403, 'Forbidden.');
        }

        $company = CompanySetting::first()?->toArray() ?? ['company_name' => 'CBMS Demo Company'];

        $pdf = Pdf::loadView('pdf.quotation', [
            'quotation' => $quotation,
            'company' => $company,
        ]);

        return $pdf->download("{$quotation->quotation_number}.pdf");
    }

    private function authorizeDecision(Request $request, Quotation $quotation): void
    {
        $user = $request->user()->loadMissing('roles');
        if ($user->hasRole(Role::CLIENT)) {
            $quotation->loadMissing('client');
            abort_if($quotation->client?->user_id !== $user->id, 403, 'Forbidden.');
        }
    }

    private function validateQuotation(Request $request): array
    {
        return $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'contact_id' => ['nullable', 'integer', 'exists:contacts,id'],
            'issue_date' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:issue_date'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'terms' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_service_id' => ['nullable', 'integer', 'exists:products_services,id'],
            'items.*.name' => ['required_without:items.*.product_service_id', 'nullable', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.unit' => ['nullable', 'string', 'max:40'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required_without:items.*.product_service_id', 'nullable', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
    }

    private function resolveCatalogItems(array $items): array
    {
        $ids = collect($items)->pluck('product_service_id')->filter()->unique()->all();
        $catalogById = ProductService::whereIn('id', $ids)->get()->keyBy('id');

        $resolved = [];
        foreach ($items as $idx => $line) {
            $catalogItem = ! empty($line['product_service_id'])
                ? $catalogById->get($line['product_service_id'])
                : null;

            if ($catalogItem && ! $catalogItem->is_active) {
                throw ValidationException::withMessages([
                    "items.{$idx}.product_service_id" => ['Artikulli i zgjedhur në katalog është joaktiv dhe nuk mund të shtohet.'],
                ]);
            }

            $resolved[] = [
                'product_service_id' => $catalogItem?->id,
                'item_code' => $catalogItem?->code,
                'name' => $line['name'] ?? $catalogItem?->name,
                'description' => $line['description'] ?? $catalogItem?->description,
                'unit' => $line['unit'] ?? $catalogItem?->unit ?? 'njësi',
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'] ?? $catalogItem?->price ?? 0,
                'discount_percent' => $line['discount_percent'] ?? 0,
                'tax_rate' => $line['tax_rate'] ?? $catalogItem?->tax_rate ?? 18,
            ];
        }

        return $resolved;
    }

    private function nextQuotationNumber(string $year): string
    {
        $prefix = "QUO-{$year}-";
        $last = Quotation::where('quotation_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('quotation_number');

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', $last, $matches)) {
            $seq = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
