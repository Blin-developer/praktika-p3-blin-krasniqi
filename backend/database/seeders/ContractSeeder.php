<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Contract;
use App\Models\ContractHistory;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Database\Seeder;

class ContractSeeder extends Seeder
{
    public function run(): void
    {
        if (Contract::count() >= 4) {
            return;
        }

        $sales = User::where('email', 'sales@cbms.demo')->first() ?? User::first();
        $clients = Client::all();
        $approvedQuotation = Quotation::where('status', Quotation::STATUS_APPROVED)->first();

        if ($clients->isEmpty()) {
            return;
        }

        $contracts = [
            [
                'contract_number' => 'CNT-2026-0001',
                'client_id' => $clients[0]->id,
                'quotation_id' => $approvedQuotation?->id,
                'title' => 'Kontratë për Zhvillim Web & Mirëmbajtje',
                'start_date' => now()->subMonths(2)->toDateString(),
                'end_date' => now()->addDays(20)->toDateString(), // expiring within 30 days!
                'value' => 1800.00,
                'services_summary' => 'Zhvillim web, hosting cloud dhe mirëmbajtje mujore SLA.',
                'status' => Contract::STATUS_ACTIVE,
                'is_visible_to_client' => true,
            ],
            [
                'contract_number' => 'CNT-2026-0002',
                'client_id' => $clients[1 % $clients->count()]->id,
                'quotation_id' => null,
                'title' => 'Kontratë Vjetore për Suport Teknik',
                'start_date' => now()->subMonths(1)->toDateString(),
                'end_date' => now()->addMonths(11)->toDateString(),
                'value' => 2400.00,
                'services_summary' => 'Asistencë teknike mujore dhe monitorim i serverëve.',
                'status' => Contract::STATUS_ACTIVE,
                'is_visible_to_client' => true,
            ],
            [
                'contract_number' => 'CNT-2026-0003',
                'client_id' => $clients[2 % $clients->count()]->id,
                'quotation_id' => null,
                'title' => 'Kontratë E-Commerce (Draft)',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addMonths(6)->toDateString(),
                'value' => 1650.00,
                'services_summary' => 'Ndërtimi i dyqanit online dhe integrimi me depo.',
                'status' => Contract::STATUS_DRAFT,
                'is_visible_to_client' => false,
            ],
            [
                'contract_number' => 'CNT-2026-0004',
                'client_id' => $clients[3 % $clients->count()]->id,
                'quotation_id' => null,
                'title' => 'Kontratë e Përfunduar — Dizajn UI/UX',
                'start_date' => now()->subMonths(8)->toDateString(),
                'end_date' => now()->subMonths(2)->toDateString(),
                'value' => 750.00,
                'services_summary' => 'Prototipi Figma dhe identiteti vizual.',
                'status' => Contract::STATUS_COMPLETED,
                'is_visible_to_client' => true,
            ],
        ];

        foreach ($contracts as $item) {
            $contract = Contract::updateOrCreate(
                ['contract_number' => $item['contract_number']],
                array_merge($item, ['owner_id' => $sales?->id])
            );

            if ($contract->history()->count() === 0) {
                ContractHistory::create([
                    'contract_id' => $contract->id,
                    'user_id' => $sales?->id,
                    'from_status' => null,
                    'to_status' => $contract->status,
                    'comment' => 'Kontratë demo e krijuar nga seeder-i.',
                    'created_at' => now()->subDays(5),
                ]);
            }
        }
    }
}
