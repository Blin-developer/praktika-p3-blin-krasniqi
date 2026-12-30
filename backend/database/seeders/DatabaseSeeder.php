<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CompanySettingSeeder::class,
            UserSeeder::class,
            ClientSeeder::class,
            CatalogSeeder::class,
            QuotationSeeder::class,
            ContractSeeder::class,
            InvoiceSeeder::class,
        ]);
    }
}
