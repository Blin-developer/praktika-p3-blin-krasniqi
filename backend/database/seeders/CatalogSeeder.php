<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ProductService;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Zhvillim Web & Software', 'slug' => 'web-software', 'description' => 'Aplikacione web, API dhe sisteme biznesore'],
            ['name' => 'Hosting & Cloud', 'slug' => 'hosting-cloud', 'description' => 'Serverë, domain dhe backup'],
            ['name' => 'Mirëmbajtje & Suport', 'slug' => 'maintenance-support', 'description' => 'Mirëmbajtje mujore dhe asistencë teknike'],
            ['name' => 'Dizajn & Konsulencë', 'slug' => 'design-consulting', 'description' => 'UI/UX dizajn, auditim dhe trajnime'],
        ];

        $catMap = [];
        foreach ($categories as $cat) {
            $model = Category::updateOrCreate(['slug' => $cat['slug']], $cat);
            $catMap[$cat['slug']] = $model->id;
        }

        $items = [
            ['code' => 'SRV-WEB-01', 'category' => 'web-software', 'name' => 'Web Development (Faqe Biznesi)', 'type' => 'service', 'unit' => 'projekt', 'price' => 800.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-WEB-02', 'category' => 'web-software', 'name' => 'E-Commerce Platformë', 'type' => 'service', 'unit' => 'projekt', 'price' => 1650.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-WEB-03', 'category' => 'web-software', 'name' => 'Zhvillim REST API i Personalizuar', 'type' => 'service', 'unit' => 'orë', 'price' => 45.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-WEB-04', 'category' => 'web-software', 'name' => 'Integrim me Sistemi i Jashtëm (ERP/CRM)', 'type' => 'service', 'unit' => 'projekt', 'price' => 600.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-HST-01', 'category' => 'hosting-cloud', 'name' => 'Cloud Hosting Standard', 'type' => 'service', 'unit' => 'muaj', 'price' => 10.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-HST-02', 'category' => 'hosting-cloud', 'name' => 'Cloud VPS Dedikuar', 'type' => 'service', 'unit' => 'muaj', 'price' => 45.00, 'tax_rate' => 18.00],
            ['code' => 'PRD-DOM-01', 'category' => 'hosting-cloud', 'name' => 'Regjistrim Domain (.com / .net)', 'type' => 'product', 'unit' => 'vit', 'price' => 18.00, 'tax_rate' => 18.00],
            ['code' => 'PRD-SSL-01', 'category' => 'hosting-cloud', 'name' => 'Certifikatë SSL Wildcard', 'type' => 'product', 'unit' => 'vit', 'price' => 75.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-MNT-01', 'category' => 'maintenance-support', 'name' => 'Mirëmbajtje Mujore Bazë', 'type' => 'service', 'unit' => 'muaj', 'price' => 60.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-MNT-02', 'category' => 'maintenance-support', 'name' => 'Mirëmbajtje Enterprise & SLA', 'type' => 'service', 'unit' => 'muaj', 'price' => 180.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-SUP-01', 'category' => 'maintenance-support', 'name' => 'Asistencë Teknike On-Demand', 'type' => 'service', 'unit' => 'orë', 'price' => 35.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-DSN-01', 'category' => 'design-consulting', 'name' => 'Dizajn UI/UX (Figma Prototype)', 'type' => 'service', 'unit' => 'projekt', 'price' => 450.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-DSN-02', 'category' => 'design-consulting', 'name' => 'Identitet Vizual & Logo', 'type' => 'service', 'unit' => 'projekt', 'price' => 300.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-CON-01', 'category' => 'design-consulting', 'name' => 'Konsulencë Arkitekture & Sigurie', 'type' => 'service', 'unit' => 'orë', 'price' => 55.00, 'tax_rate' => 18.00],
            ['code' => 'SRV-TRN-01', 'category' => 'design-consulting', 'name' => 'Trajnim i Stafit për Sistemin', 'type' => 'service', 'unit' => 'sesione', 'price' => 120.00, 'tax_rate' => 0.00],
        ];

        foreach ($items as $item) {
            ProductService::updateOrCreate(
                ['code' => $item['code']],
                [
                    'category_id' => $catMap[$item['category']] ?? null,
                    'name' => $item['name'],
                    'type' => $item['type'],
                    'unit' => $item['unit'],
                    'price' => $item['price'],
                    'tax_rate' => $item['tax_rate'],
                    'is_active' => true,
                ]
            );
        }
    }
}
