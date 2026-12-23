<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Administrator',
                'slug' => Role::ADMIN,
                'description' => 'Full access to users, roles, configuration, all modules, and audit logs.',
            ],
            [
                'name' => 'Sales Manager',
                'slug' => Role::SALES_MANAGER,
                'description' => 'Manages clients, contacts, catalog, quotations, and contracts.',
            ],
            [
                'name' => 'Finance Manager',
                'slug' => Role::FINANCE_MANAGER,
                'description' => 'Manages invoices, payments, expenses, financial reports, and PDFs.',
            ],
            [
                'name' => 'Project Manager',
                'slug' => Role::PROJECT_MANAGER,
                'description' => 'Manages projects, tasks, teams, time entries, and assigned tickets.',
            ],
            [
                'name' => 'Employee',
                'slug' => Role::EMPLOYEE,
                'description' => 'Works on assigned tasks/tickets, logs hours, and uploads documents.',
            ],
            [
                'name' => 'Client',
                'slug' => Role::CLIENT,
                'description' => 'Client portal access to own quotations, contracts, projects, invoices, payments, and tickets.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['slug' => $role['slug']],
                [
                    'name' => $role['name'],
                    'description' => $role['description'],
                ]
            );
        }
    }
}
