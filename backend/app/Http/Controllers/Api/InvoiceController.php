<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\InvoiceSequence;
use App\Models\ProductService;
use App\Models\Role;
use App\Services\AuditLogger;
use App\Services\DocumentCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Invoice::with(['client:id,name', 'quotation:id,quotation_number', 'creator:id,name'])
            ->orderByDesc('id');

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($paymentStatus = $request->string('payment_status')->trim()->toString()) {
            $query->where('payment_status', $paymentStatus);
        }

        if ($request->boolean('overdue')) {
            $query->where('status', Invoice::STATUS_ISSUED)
                ->where('balance_due', '>', 0)
                ->whereDate('due_date', '<', today());
        }

        if ($clientId = $request->integer('client_id')) {
            $query->where('client_id', $clientId);
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        return response()->json($query->paginate($perPage));
    }

    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        $user = $request->user()->loadMissing('roles');
        $invoice->load(['client:id,name,business_id,email,phone,address,city,country,user_id', 'quotation:id,quotation_number', 'creator:id,name', 'canceller:id,name', 'items']);

        if ($user->hasRole(Role::CLIENT)) {
            abort_if($invoice->client?->user_id !== $user->id || $invoice->status === Invoice::STATUS_DRAFT, 403, 'Forbidden.');
        }

        return response()->json(['invoice' => $invoice]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateInvoice($request);
        $preparedItems = $this->resolveCatalogItems($validated['items']);
        $calc = DocumentCalculator::calculate($preparedItems, $validated['discount_percent'] ?? 0);

        $invoice = DB::transaction(function () use ($validated, $calc, $request) {
            $invoice = Invoice::create([
                'invoice_number' => null,
                'client_id' => $validated['client_id'],
                'created_by' => $request->user()->id,
                'issue_date' => $validated['issue_date'],
                'due_date' => $validated['due_date'],
                'status' => Invoice::STATUS_DRAFT,
                'payment_status' => Invoice::PAYMENT_UNPAID,
                'discount_percent' => $validated['discount_percent'] ?? 0,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'net_total' => $calc['net_total'],
                'tax_total' => $calc['tax_total'],
                'total' => $calc['total'],
                'paid_amount' => '0.00',
                'balance_due' => $calc['total'],
                'terms' => $validated['terms'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($calc['items'] as $line) {
                $invoice->items()->create($line);
            }

            AuditLogger::log(
                action: 'invoice.created',
                userId: $request->user()->id,
                auditableType: Invoice::class,
                auditableId: $invoice->id,
                newValues: ['status' => Invoice::STATUS_DRAFT, 'total' => $invoice->total],
                request: $request
            );

            return $invoice;
        });

        return response()->json(['invoice' => $invoice->load(['client:id,name', 'items'])], 201);
    }

    public function update(Request $request, Invoice $invoice): JsonResponse
    {
        if ($invoice->status !== Invoice::STATUS_DRAFT) {
            return response()->json([
                'message' => 'Only draft invoices can be edited directly.',
            ], 422);
        }

        $validated = $this->validateInvoice($request);
        $preparedItems = $this->resolveCatalogItems($validated['items']);
        $calc = DocumentCalculator::calculate($preparedItems, $validated['discount_percent'] ?? 0);

        DB::transaction(function () use ($invoice, $validated, $calc) {
            $invoice->update([
                'client_id' => $validated['client_id'],
                'issue_date' => $validated['issue_date'],
                'due_date' => $validated['due_date'],
                'discount_percent' => $validated['discount_percent'] ?? 0,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'net_total' => $calc['net_total'],
                'tax_total' => $calc['tax_total'],
                'total' => $calc['total'],
                'balance_due' => $calc['total'],
                'terms' => $validated['terms'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $invoice->items()->delete();
            foreach ($calc['items'] as $line) {
                $invoice->items()->create($line);
            }
        });

        return response()->json(['invoice' => $invoice->fresh(['client:id,name', 'items'])]);
    }

    public function issue(Request $request, Invoice $invoice): JsonResponse
    {
        if ($invoice->status !== Invoice::STATUS_DRAFT) {
            return response()->json(['message' => 'Only draft invoices can be issued.'], 422);
        }

        if ($invoice->items()->count() === 0) {
            return response()->json(['message' => 'Invoice must have at least one item before issuing.'], 422);
        }

        $issued = DB::transaction(function () use ($invoice, $request) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->status !== Invoice::STATUS_DRAFT) {
                abort(422, 'Invoice is no longer a draft.');
            }

            $year = (int) $invoice->issue_date->format('Y');
            $sequence = InvoiceSequence::lockForUpdate()->firstOrCreate(
                ['year' => $year],
                ['last_number' => 0]
            );
            $sequence->increment('last_number');
            $nextNumber = $sequence->last_number;

            $company = CompanySetting::first();
            $prefix = $company?->invoice_prefix ?: 'INV';
            $invoiceNumber = sprintf('%s-%d-%04d', $prefix, $year, $nextNumber);

            $client = Client::findOrFail($invoice->client_id);

            $invoice->update([
                'invoice_number' => $invoiceNumber,
                'status' => Invoice::STATUS_ISSUED,
                'payment_status' => Invoice::PAYMENT_UNPAID,
                'paid_amount' => '0.00',
                'balance_due' => $invoice->total,
                'company_snapshot' => $company ? $company->only([
                    'company_name', 'business_id', 'email', 'phone', 'address', 'city', 'country', 'currency',
                ]) : ['company_name' => 'CBMS Demo Company', 'currency' => 'EUR'],
                'client_snapshot' => $client->only([
                    'name', 'type', 'business_id', 'email', 'phone', 'address', 'city', 'country',
                ]),
                'issued_at' => now('UTC'),
            ]);

            AuditLogger::log(
                action: 'invoice.issued',
                userId: $request->user()->id,
                auditableType: Invoice::class,
                auditableId: $invoice->id,
                newValues: ['invoice_number' => $invoiceNumber, 'total' => $invoice->total],
                request: $request
            );

            return $invoice;
        });

        return response()->json(['invoice' => $issued->fresh(['client:id,name', 'items'])]);
    }

    public function cancel(Request $request, Invoice $invoice): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($invoice->status !== Invoice::STATUS_ISSUED) {
            return response()->json(['message' => 'Only issued invoices can be cancelled.'], 422);
        }

        if (bccomp((string) $invoice->paid_amount, '0.00', 2) > 0) {
            return response()->json([
                'message' => 'Cannot cancel an invoice that has active payments. Void the payments first.',
            ], 422);
        }

        DB::transaction(function () use ($invoice, $validated, $request) {
            $invoice->update([
                'status' => Invoice::STATUS_CANCELLED,
                'balance_due' => '0.00',
                'cancelled_at' => now('UTC'),
                'cancelled_by' => $request->user()->id,
                'cancellation_reason' => $validated['reason'],
            ]);

            AuditLogger::log(
                action: 'invoice.cancelled',
                userId: $request->user()->id,
                auditableType: Invoice::class,
                auditableId: $invoice->id,
                oldValues: ['status' => Invoice::STATUS_ISSUED],
                newValues: ['status' => Invoice::STATUS_CANCELLED, 'reason' => $validated['reason']],
                request: $request
            );
        });

        return response()->json(['invoice' => $invoice->fresh(['client:id,name', 'items'])]);
    }

    public function pdf(Request $request, Invoice $invoice): Response
    {
        $user = $request->user()->loadMissing('roles');
        $invoice->load(['client', 'items']);

        if ($user->hasRole(Role::CLIENT)) {
            abort_if($invoice->client?->user_id !== $user->id || $invoice->status === Invoice::STATUS_DRAFT, 403, 'Forbidden.');
        }

        $company = $invoice->company_snapshot ?: (CompanySetting::first()?->toArray() ?? ['company_name' => 'CBMS Demo Company']);
        $clientInfo = $invoice->client_snapshot ?: ($invoice->client?->toArray() ?? []);

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'company' => $company,
            'clientInfo' => $clientInfo,
        ]);

        $filename = ($invoice->invoice_number ?: "DRAFT-INV-{$invoice->id}").'.pdf';

        return $pdf->download($filename);
    }

    private function validateInvoice(Request $request): array
    {
        return $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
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
                    "items.{$idx}.product_service_id" => ['Artikulli i zgjedhur në katalog është joaktiv.'],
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
}
