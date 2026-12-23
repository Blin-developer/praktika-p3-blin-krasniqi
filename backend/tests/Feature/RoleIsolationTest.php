<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\CompanySettingSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleSeeder::class,
            CompanySettingSeeder::class,
            UserSeeder::class,
        ]);
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/users')->assertStatus(401);
        $this->getJson('/api/settings/company')->assertStatus(401);
    }

    public function test_admin_can_list_and_create_users_and_update_settings(): void
    {
        $admin = User::where('email', 'admin@cbms.demo')->firstOrFail();
        Sanctum::actingAs($admin);

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(6, 'data');

        $employeeRoleId = Role::where('slug', Role::EMPLOYEE)->firstOrFail()->id;

        $this->postJson('/api/users', [
            'name' => 'New Employee',
            'email' => 'new.employee@cbms.demo',
            'password' => 'Password123!',
            'role_ids' => [$employeeRoleId],
        ])->assertStatus(201)
            ->assertJsonPath('user.email', 'new.employee@cbms.demo');

        $this->putJson('/api/settings/company', [
            'company_name' => 'Lipjan Digital Updated',
            'country' => 'Kosovo',
            'currency' => 'EUR',
            'default_tax_rate' => 18,
            'quotation_prefix' => 'QUO',
            'invoice_prefix' => 'INV',
        ])->assertOk()
            ->assertJsonPath('settings.company_name', 'Lipjan Digital Updated');
    }

    public function test_non_admin_roles_cannot_access_user_management_or_update_company_settings(): void
    {
        $nonAdminEmails = [
            'sales@cbms.demo',
            'finance@cbms.demo',
            'pm@cbms.demo',
            'employee@cbms.demo',
            'client@cbms.demo',
        ];

        $employeeRoleId = Role::where('slug', Role::EMPLOYEE)->firstOrFail()->id;

        foreach ($nonAdminEmails as $email) {
            $user = User::where('email', $email)->firstOrFail();
            Sanctum::actingAs($user);

            $this->getJson('/api/users')->assertStatus(403);
            $this->postJson('/api/users', [
                'name' => 'Blocked',
                'email' => 'blocked_'.$user->id.'@cbms.demo',
                'password' => 'Password123!',
                'role_ids' => [$employeeRoleId],
            ])->assertStatus(403);

            $this->putJson('/api/settings/company', [
                'company_name' => 'Unauthorized',
                'country' => 'Kosovo',
                'currency' => 'EUR',
                'default_tax_rate' => 18,
                'quotation_prefix' => 'QUO',
                'invoice_prefix' => 'INV',
            ])->assertStatus(403);
        }
    }
}
