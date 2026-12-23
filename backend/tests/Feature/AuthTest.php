<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_user_can_login_and_fetch_profile_with_roles(): void
    {
        $user = User::create([
            'name' => 'Admin Test',
            'email' => 'admin.test@cbms.demo',
            'password' => Hash::make('Password123!'),
            'is_active' => true,
        ]);
        $user->roles()->sync([Role::where('slug', Role::ADMIN)->first()->id]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin.test@cbms.demo',
            'password' => 'Password123!',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'is_active', 'roles', 'role_slugs'],
            ])
            ->assertJsonPath('user.role_slugs.0', Role::ADMIN);

        $token = $response->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin.test@cbms.demo');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/logout')
            ->assertOk();
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::create([
            'name' => 'User Test',
            'email' => 'user@cbms.demo',
            'password' => Hash::make('Password123!'),
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'user@cbms.demo',
            'password' => 'WrongPassword',
        ])->assertStatus(401);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::create([
            'name' => 'Inactive User',
            'email' => 'inactive@cbms.demo',
            'password' => Hash::make('Password123!'),
            'is_active' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'inactive@cbms.demo',
            'password' => 'Password123!',
        ])->assertStatus(403);
    }
}
