<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $demoUsers = [
            [
                'name' => 'Admin Demo',
                'email' => 'admin@cbms.demo',
                'phone' => '+383 44 111 001',
                'role' => Role::ADMIN,
            ],
            [
                'name' => 'Sales Manager Demo',
                'email' => 'sales@cbms.demo',
                'phone' => '+383 44 111 002',
                'role' => Role::SALES_MANAGER,
            ],
            [
                'name' => 'Finance Manager Demo',
                'email' => 'finance@cbms.demo',
                'phone' => '+383 44 111 003',
                'role' => Role::FINANCE_MANAGER,
            ],
            [
                'name' => 'Project Manager Demo',
                'email' => 'pm@cbms.demo',
                'phone' => '+383 44 111 004',
                'role' => Role::PROJECT_MANAGER,
            ],
            [
                'name' => 'Employee Demo',
                'email' => 'employee@cbms.demo',
                'phone' => '+383 44 111 005',
                'role' => Role::EMPLOYEE,
            ],
            [
                'name' => 'Client Demo',
                'email' => 'client@cbms.demo',
                'phone' => '+383 44 111 006',
                'role' => Role::CLIENT,
            ],
        ];

        $rolesBySlug = Role::all()->keyBy('slug');

        foreach ($demoUsers as $item) {
            $user = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'password' => Hash::make('Password123!'),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $role = $rolesBySlug->get($item['role']);
            if ($role) {
                $user->roles()->sync([$role->id]);
            }
        }
    }
}
