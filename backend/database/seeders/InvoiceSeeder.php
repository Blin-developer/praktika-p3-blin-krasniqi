<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\InvoiceSequence;
use App\Models\ProductService;
use App\Models\User;
use App\Services\DocumentCalculator;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        if (Invoice::count() >= 15) {
            return;
        }

        $finance = User::where('email', 'finance@cbms.demo')->first() ?? User::first();
        $clients = Client::all();
        $catalog = ProductService::where('is_active', true)->get();
        $company = CompanySetting::first()?->toArray() ?? ['company_name' => 'Lipjan Digital Solutions Sh.p.k.'];

        if ($clients->isEmpty() || $catalog->isEmpty()) {
            return;
        }

        $specs = [
            ['status' => Invoice::STATUS_ISSUED, 'payment' => Invoice::PAYMENT_PAID, 'overdue' => false],
            ['status' => Invoice::STATUS_ISSUED, 'payment' => Invoice::PAYMENT_PAID, 'overdue' => false],
            ['status' => Invoice::STATUS_ISSUED, 'payment' => Invoice::PAYMENT_PAID, 'overdue' => false],
            ['status' => Invoice::STATUS_ISSUED, 'payment' => Invoice::PAYMENT_PARTIAL, 'overdue' => false],
            ['status' => Invoice::STATUS_ISSUED, 'payment' => Invoice::PAYMENT_PARTIAL, 'overdue' => true],
            ['status' => Invoice::STATUS_ISSUED, 'payment' => Invoice::PAYMENT_PARTIAL, 'overdue' => false],
            ['status' => Invoice::STATUS_ISSUED, 'payment' => Invoice::PAYMENT_UNPAID, 'overdue' => true],
            ['status' => Invoice::STATUS_ISSUED, 'payment' => Invoice::PAYMENT_UNPAID, 'overdue' => true],
            ['status' => Invoice::STATUS_ISSUED, 'payment' => Invoice::PAYMENT_UNPAID, 'overdue' => false],
            ['status' => Invoice::STATUS_ISSUED, 'payment' => Invoice::PAYMENT_UNPAID, 'overdue' => false],
            ['status' => Invoice::STATUS_DRAFT, 'payment' => Invoice::PAYMENT_UNPAID, 'overdue' => false],
            ['status' => Invoice::STATUS_DRAFT, 'payment' => Invoice::PAYMENT_UNPAID, 'overdue' => false],
            ['status' => Invoice::STATUS_DRAFT, 'payment' => Invoice::PAYMENT_UNPAID, 'overdue' => false],
            ['status' => Invoice::STATUS_CANCELLED, 'payment' => Invoice::PAYMENT_UNPAID, 'overdue' => false],
            ['status' => Invoice::STATUS_CANCELLED, 'payment' => Invoice::PAYMENT_UNPAID, 'overdue' => false],
        ];

        $year = (int) now()->format('Y');
        $seq = 0;

        foreach ($specs as $idx => $spec) {
            $client = $clients[$idx % $clients->count()];
            $itemA = $catalog[$idx % $catalog->count()];
            $itemB = $catalog[($idx + 3) % $catalog->count()];

            $calc = DocumentCalculator::calculate([
                [
                    'product_service_id' => $itemA->id,
                    'item_code' => $itemA->code,
                    'name' => $itemA->name,
                    'unit' => $itemA->unit,
                    'quantity' => 1,
                    'unit_price' => $itemA->price,
                    'tax_rate' => $itemA->tax_rate,
                ],
                [
                    'product_service_id' => $itemB->id,
                    'item_code' => $itemB->code,
                    'name' => $itemB->name,
                    'unit' => $itemB->unit,
                    'quantity' => 2,
                    'unit_price' => $itemB->price,
                    'tax_rate' => $itemB->tax_rate,
                ],
            ], $idx % 4 === 0 ? 10 : 0);

            $invoiceNumber = null;
            if ($spec['status'] !== Invoice::STATUS_DRAFT) {
                $seq++;
                $invoiceNumber = sprintf('INV-%d-%04d', $year, $seq);
            }

            $paidAmount = '0.00';
            $balanceDue = $calc['total'];
            if ($spec['status'] === Invoice::STATUS_ISSUED) {
                if ($spec['payment'] === Invoice::PAYMENT_PAID) {
                    $paidAmount = $calc['total'];
                    $balanceDue = '0.00';
                } elseif ($spec['payment'] === Invoice::PAYMENT_PARTIAL) {
                    $paidAmount = bcdiv($calc['total'], '2', 2);
                    $balanceDue = bcsub($calc['total'], $paidAmount, 2);
                }
            } elseif ($spec['status'] === Invoice::STATUS_CANCELLED) {
                $balanceDue = '0.00';
            }

            $issueDate = $spec['overdue'] ? now()->subDays(25) : now()->subDays(5);
            $dueDate = $spec['overdue'] ? now()->subDays(5) : now()->addDays(15);

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'client_id' => $client->id,
                'created_by' => $finance?->id,
                'issue_date' => $issueDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'status' => $spec['status'],
                'payment_status' => $spec['payment'],
                'discount_percent' => $idx % 4 === 0 ? 10 : 0,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'net_total' => $calc['net_total'],
                'tax_total' => $calc['tax_total'],
                'total' => $calc['total'],
                'paid_amount' => $paidAmount,
                'balance_due' => $balanceDue,
                'terms' => 'Afati i pagesës 15 ditë nga lëshimi.',
                'company_snapshot' => $spec['status'] !== Invoice::STATUS_DRAFT ? $company : null,
                'client_snapshot' => $spec['status'] !== Invoice::STATUS_DRAFT ? $client->only(['name', 'business_id', 'email', 'phone', 'address', 'city', 'country']) : null,
                'issued_at' => $spec['status'] !== Invoice::STATUS_DRAFT ? $issueDate : null,
                'cancelled_at' => $spec['status'] === Invoice::STATUS_CANCELLED ? now()->subDays(1) : null,
                'cancelled_by' => $spec['status'] === Invoice::STATUS_CANCELLED ? $finance?->id : null,
                'cancellation_reason' => $spec['status'] === Invoice::STATUS_CANCELLED ? 'Faturë e anuluar para pagesës (demo).' : null,
            ]);

            foreach ($calc['items'] as $line) {
                $invoice->items()->create($line);
            }
        }

        InvoiceSequence::updateOrCreate(['year' => $year], ['last_number' => $seq]);
    }
}
