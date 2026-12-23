<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use Illuminate\Database\Seeder;

class CompanySettingSeeder extends Seeder
{
    public function run(): void
    {
        CompanySetting::updateOrCreate(
            ['id' => 1],
            [
                'company_name' => 'Lipjan Digital Solutions Sh.p.k.',
                'business_id' => '810000123',
                'email' => 'info@lipjandigital.demo',
                'phone' => '+383 44 100 200',
                'address' => 'Rruga Adem Jashari nr. 10',
                'city' => 'Lipjan',
                'country' => 'Kosovo',
                'currency' => 'EUR',
                'default_tax_rate' => 18.00,
                'quotation_prefix' => 'QUO',
                'invoice_prefix' => 'INV',
            ]
        );
    }
}
