<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Communication;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        $salesUser = User::where('email', 'sales@cbms.demo')->first();
        $adminUser = User::where('email', 'admin@cbms.demo')->first();
        $clientPortalUser = User::where('email', 'client@cbms.demo')->first();

        $ownerId = $salesUser?->id ?? $adminUser?->id;

        $clients = [
            [
                'name' => 'TechNova Solutions Sh.p.k.',
                'type' => Client::TYPE_BUSINESS,
                'business_id' => '811234501',
                'email' => 'contact@technova.demo',
                'phone' => '+383 44 200 101',
                'address' => 'Bulevardi Nënë Tereza 45',
                'city' => 'Prishtinë',
                'status' => Client::STATUS_ACTIVE,
                'user_id' => $clientPortalUser?->id,
                'notes' => 'Klient kryesor për zhvillim web dhe mirëmbajtje mujore.',
                'contacts' => [
                    ['name' => 'Arben Krasniqi', 'role' => 'CEO', 'email' => 'arben@technova.demo', 'phone' => '+383 44 200 102', 'is_primary' => true],
                    ['name' => 'Elona Berisha', 'role' => 'Finance Lead', 'email' => 'elona@technova.demo', 'phone' => '+383 44 200 103', 'is_primary' => false],
                ],
            ],
            [
                'name' => 'Alba Logistics Group',
                'type' => Client::TYPE_BUSINESS,
                'business_id' => '811234502',
                'email' => 'info@albalogistics.demo',
                'phone' => '+383 44 200 201',
                'address' => 'Zona Industriale p.n.',
                'city' => 'Lipjan',
                'status' => Client::STATUS_ACTIVE,
                'notes' => 'Kërkon sistem raportimi dhe integrim me depo.',
                'contacts' => [
                    ['name' => 'Driton Gashi', 'role' => 'Operations Manager', 'email' => 'driton@albalogistics.demo', 'phone' => '+383 44 200 202', 'is_primary' => true],
                    ['name' => 'Besarta Hoxha', 'role' => 'Accountant', 'email' => 'besarta@albalogistics.demo', 'phone' => '+383 44 200 203', 'is_primary' => false],
                ],
            ],
            [
                'name' => 'Kosova Fresh Market',
                'type' => Client::TYPE_BUSINESS,
                'business_id' => '811234503',
                'email' => 'office@kosovafresh.demo',
                'phone' => '+383 44 200 301',
                'address' => 'Rruga Skënderbeu 18',
                'city' => 'Ferizaj',
                'status' => Client::STATUS_ACTIVE,
                'notes' => 'E-commerce dhe shërbime hosting.',
                'contacts' => [
                    ['name' => 'Fatos Morina', 'role' => 'Director', 'email' => 'fatos@kosovafresh.demo', 'phone' => '+383 44 200 302', 'is_primary' => true],
                    ['name' => 'Liridona Shala', 'role' => 'Marketing', 'email' => 'liridona@kosovafresh.demo', 'phone' => '+383 44 200 303', 'is_primary' => false],
                ],
            ],
            [
                'name' => 'Dr. Blendon Mehmeti',
                'type' => Client::TYPE_INDIVIDUAL,
                'business_id' => null,
                'email' => 'blendon.mehmeti@demo.local',
                'phone' => '+383 49 300 401',
                'address' => 'Rruga Rexhep Luci 12',
                'city' => 'Prishtinë',
                'status' => Client::STATUS_ACTIVE,
                'notes' => 'Faqe prezantuese për klinikë dentare.',
                'contacts' => [
                    ['name' => 'Blendon Mehmeti', 'role' => 'Pronar', 'email' => 'blendon.mehmeti@demo.local', 'phone' => '+383 49 300 401', 'is_primary' => true],
                ],
            ],
            [
                'name' => 'Balkan Build Engineering',
                'type' => Client::TYPE_BUSINESS,
                'business_id' => '811234505',
                'email' => 'hello@balkanbuild.demo',
                'phone' => '+383 44 200 501',
                'address' => 'Lagjja Marigona 7',
                'city' => 'Graçanicë',
                'status' => Client::STATUS_POTENTIAL,
                'notes' => 'Në negocim për portal të brendshëm të projekteve.',
                'contacts' => [
                    ['name' => 'Valon Rexhepi', 'role' => 'CTO', 'email' => 'valon@balkanbuild.demo', 'phone' => '+383 44 200 502', 'is_primary' => true],
                    ['name' => 'Genta Islami', 'role' => 'Procurement', 'email' => 'genta@balkanbuild.demo', 'phone' => '+383 44 200 503', 'is_primary' => false],
                ],
            ],
            [
                'name' => 'Studio Arkitektura A&B',
                'type' => Client::TYPE_BUSINESS,
                'business_id' => '811234506',
                'email' => 'studio@arkitekturaab.demo',
                'phone' => '+383 44 200 601',
                'address' => 'Pejton, Rr. Pashko Vasa 5',
                'city' => 'Prishtinë',
                'status' => Client::STATUS_ACTIVE,
                'notes' => 'Portfolio digjitale dhe mirëmbajtje.',
                'contacts' => [
                    ['name' => 'Aulona Bytyqi', 'role' => 'Lead Architect', 'email' => 'aulona@arkitekturaab.demo', 'phone' => '+383 44 200 602', 'is_primary' => true],
                ],
            ],
            [
                'name' => 'Egzon Kryeziu (Konsulent)',
                'type' => Client::TYPE_INDIVIDUAL,
                'business_id' => null,
                'email' => 'egzon.kryeziu@demo.local',
                'phone' => '+383 45 600 701',
                'address' => 'Rruga Zahir Pajaziti 22',
                'city' => 'Prizren',
                'status' => Client::STATUS_POTENTIAL,
                'notes' => 'Interesuar për CRM të personalizuar.',
                'contacts' => [
                    ['name' => 'Egzon Kryeziu', 'role' => 'Konsulent', 'email' => 'egzon.kryeziu@demo.local', 'phone' => '+383 45 600 701', 'is_primary' => true],
                ],
            ],
            [
                'name' => 'GreenEnergy Kosovo Sh.p.k.',
                'type' => Client::TYPE_BUSINESS,
                'business_id' => '811234508',
                'email' => 'info@greenenergy.demo',
                'phone' => '+383 44 200 801',
                'address' => 'Rruga e Gjilanit km 4',
                'city' => 'Lipjan',
                'status' => Client::STATUS_ACTIVE,
                'notes' => 'Kontratë vjetore për suport teknik.',
                'contacts' => [
                    ['name' => 'Kushtrim Salihu', 'role' => 'Managing Partner', 'email' => 'kushtrim@greenenergy.demo', 'phone' => '+383 44 200 802', 'is_primary' => true],
                    ['name' => 'Rina Veseli', 'role' => 'Admin', 'email' => 'rina@greenenergy.demo', 'phone' => '+383 44 200 803', 'is_primary' => false],
                ],
            ],
            [
                'name' => 'EduTech Academy',
                'type' => Client::TYPE_BUSINESS,
                'business_id' => '811234509',
                'email' => 'academy@edutech.demo',
                'phone' => '+383 44 200 901',
                'address' => 'Bregu i Diellit',
                'city' => 'Prishtinë',
                'status' => Client::STATUS_INACTIVE,
                'notes' => 'Projekt i përfunduar në vitin e kaluar.',
                'contacts' => [
                    ['name' => 'Vesa Ramadani', 'role' => 'Coordinator', 'email' => 'vesa@edutech.demo', 'phone' => '+383 44 200 902', 'is_primary' => true],
                ],
            ],
            [
                'name' => 'Dardania Agro Trade',
                'type' => Client::TYPE_BUSINESS,
                'business_id' => '811234510',
                'email' => 'sales@dardaniaagro.demo',
                'phone' => '+383 44 201 001',
                'address' => 'Magjistralja Lipjan-Shtime',
                'city' => 'Lipjan',
                'status' => Client::STATUS_ACTIVE,
                'notes' => 'Klient aktiv me faturim të rregullt.',
                'contacts' => [
                    ['name' => 'Blerim Zeqiri', 'role' => 'CEO', 'email' => 'blerim@dardaniaagro.demo', 'phone' => '+383 44 201 002', 'is_primary' => true],
                    ['name' => 'Albana Mustafa', 'role' => 'Finance', 'email' => 'albana@dardaniaagro.demo', 'phone' => '+383 44 201 003', 'is_primary' => false],
                ],
            ],
        ];

        foreach ($clients as $item) {
            $contacts = $item['contacts'];
            unset($item['contacts']);

            $client = Client::updateOrCreate(
                ['email' => $item['email']],
                array_merge($item, ['owner_id' => $ownerId])
            );

            if ($client->contacts()->count() === 0) {
                foreach ($contacts as $contact) {
                    Contact::create(array_merge($contact, ['client_id' => $client->id]));
                }
            }

            if ($client->communications()->count() === 0 && $ownerId) {
                Communication::create([
                    'client_id' => $client->id,
                    'user_id' => $ownerId,
                    'type' => 'meeting',
                    'communicated_at' => now()->subDays(3),
                    'summary' => 'Takim fillestar për mbledhjen e kërkesave të biznesit.',
                    'is_internal' => false,
                ]);
            }
        }
    }
}
