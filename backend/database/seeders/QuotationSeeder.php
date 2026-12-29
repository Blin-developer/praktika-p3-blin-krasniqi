<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ProductService;
use App\Models\Quotation;
use App\Models\QuotationHistory;
use App\Models\User;
use App\Services\DocumentCalculator;
use Illuminate\Database\Seeder;

class QuotationSeeder extends Seeder
{
    public function run(): void
    {
        if (Quotation::count() >= 10) {
            return;
        }

        $sales = User::where('email', 'sales@cbms.demo')->first() ?? User::first();
        $clients = Client::with('contacts')->get();
        $catalog = ProductService::where('is_active', true)->get();

        if ($clients->isEmpty() || $catalog->isEmpty()) {
            return;
        }

        $statuses = [
            Quotation::STATUS_APPROVED,
            Quotation::STATUS_APPROVED,
            Quotation::STATUS_SENT,
            Quotation::STATUS_SENT,
            Quotation::STATUS_DRAFT,
            Quotation::STATUS_DRAFT,
            Quotation::STATUS_REJECTED,
            Quotation::STATUS_EXPIRED,
            Quotation::STATUS_APPROVED,
            Quotation::STATUS_SENT,
        ];

        foreach ($statuses as $idx => $status) {
            $num = str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT);
            $quotationNumber = "QUO-2026-{$num}";
            if (Quotation::where('quotation_number', $quotationNumber)->exists()) {
                continue;
            }

            $client = $clients[$idx % $clients->count()];
            $contact = $client->contacts->first();
            $itemA = $catalog[$idx % $catalog->count()];
            $itemB = $catalog[($idx + 4) % $catalog->count()];

            $calc = DocumentCalculator::calculate([
                [
                    'product_service_id' => $itemA->id,
                    'item_code' => $itemA->code,
                    'name' => $itemA->name,
                    'unit' => $itemA->unit,
                    'quantity' => 1,
                    'unit_price' => $itemA->price,
                    'discount_percent' => 0,
                    'tax_rate' => $itemA->tax_rate,
                ],
                [
                    'product_service_id' => $itemB->id,
                    'item_code' => $itemB->code,
                    'name' => $itemB->name,
                    'unit' => $itemB->unit,
                    'quantity' => 3,
                    'unit_price' => $itemB->price,
                    'discount_percent' => 0,
                    'tax_rate' => $itemB->tax_rate,
                ],
            ], $idx % 3 === 0 ? 10 : 0);

            $issueDate = now()->subDays(20 - $idx);
            $validUntil = $status === Quotation::STATUS_EXPIRED
                ? now()->subDays(3)
                : now()->addDays(15 + $idx);

            $quotation = Quotation::create([
                'quotation_number' => $quotationNumber,
                'version' => 1,
                'client_id' => $client->id,
                'contact_id' => $contact?->id,
                'created_by' => $sales?->id,
                'issue_date' => $issueDate->toDateString(),
                'valid_until' => $validUntil->toDateString(),
                'status' => $status,
                'discount_percent' => $idx % 3 === 0 ? 10 : 0,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'net_total' => $calc['net_total'],
                'tax_total' => $calc['tax_total'],
                'total' => $calc['total'],
                'terms' => 'Pagesa 50% në fillim, 50% pas dorëzimit. Vlefshmëria 15 ditë.',
                'sent_at' => in_array($status, [Quotation::STATUS_SENT, Quotation::STATUS_APPROVED, Quotation::STATUS_REJECTED, Quotation::STATUS_EXPIRED], true) ? $issueDate : null,
                'decided_at' => in_array($status, [Quotation::STATUS_APPROVED, Quotation::STATUS_REJECTED], true) ? now()->subDays(2) : null,
                'decided_by' => in_array($status, [Quotation::STATUS_APPROVED, Quotation::STATUS_REJECTED], true) ? $sales?->id : null,
                'rejection_reason' => $status === Quotation::STATUS_REJECTED ? 'Buxheti i shtyrë për tremujorin e ardhshëm.' : null,
            ]);

            foreach ($calc['items'] as $line) {
                $quotation->items()->create($line);
            }

            QuotationHistory::create([
                'quotation_id' => $quotation->id,
                'user_id' => $sales?->id,
                'action' => 'created',
                'from_status' => null,
                'to_status' => $status,
                'comment' => 'Ofertë demo e gjeneruar nga seeder-i.',
                'created_at' => $issueDate,
            ]);
        }
    }
}
