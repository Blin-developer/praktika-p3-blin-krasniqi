<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Database\Seeders\ClientSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CrmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleSeeder::class,
            UserSeeder::class,
            ClientSeeder::class,
        ]);
    }

    public function test_sales_manager_can_search_filter_and_paginate_clients(): void
    {
        $sales = User::where('email', 'sales@cbms.demo')->firstOrFail();
        Sanctum::actingAs($sales);

        $this->getJson('/api/clients?status=active&type=business&per_page=5')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'last_page', 'total'])
            ->assertJsonPath('per_page', 5);

        $this->getJson('/api/clients?q=TechNova')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'TechNova Solutions Sh.p.k.');
    }

    public function test_sales_manager_can_create_business_client_with_two_contacts_and_archive_restore(): void
    {
        $sales = User::where('email', 'sales@cbms.demo')->firstOrFail();
        Sanctum::actingAs($sales);

        $createRes = $this->postJson('/api/clients', [
            'name' => 'Prishtina Web Lab',
            'type' => 'business',
            'business_id' => '811999000',
            'email' => 'hello@weblab.demo',
            'status' => 'active',
            'primary_contact' => [
                'name' => 'Kontakt 1',
                'role' => 'CEO',
                'email' => 'k1@weblab.demo',
            ],
        ])->assertStatus(201);

        $clientId = $createRes->json('client.id');

        // Add second contact and set it as primary
        $this->postJson("/api/clients/{$clientId}/contacts", [
            'name' => 'Kontakt 2',
            'role' => 'CTO',
            'email' => 'k2@weblab.demo',
            'is_primary' => true,
        ])->assertStatus(201);

        $client = Client::with('contacts')->findOrFail($clientId);
        $this->assertCount(2, $client->contacts);
        $this->assertCount(1, $client->contacts->where('is_primary', true));

        // Archive and restore
        $this->deleteJson("/api/clients/{$clientId}")->assertOk();
        $this->assertSoftDeleted('clients', ['id' => $clientId]);

        $this->postJson("/api/clients/{$clientId}/restore")->assertOk();
        $this->assertDatabaseHas('clients', ['id' => $clientId, 'archived_at' => null]);
    }

    public function test_private_document_upload_download_and_validation(): void
    {
        Storage::fake('local');
        $sales = User::where('email', 'sales@cbms.demo')->firstOrFail();
        $client = Client::firstOrFail();
        Sanctum::actingAs($sales);

        // Reject unsupported file type (.php)
        $this->postJson("/api/clients/{$client->id}/documents", [
            'name' => 'Bad Script',
            'category' => 'other',
            'file' => UploadedFile::fake()->create('exploit.php', 10, 'application/x-php'),
        ])->assertStatus(422);

        // Upload valid PDF
        $uploadRes = $this->postJson("/api/clients/{$client->id}/documents", [
            'name' => 'Kontrata Baze',
            'category' => 'contract',
            'is_visible_to_client' => false,
            'file' => UploadedFile::fake()->create('contract.pdf', 100, 'application/pdf'),
        ])->assertStatus(201);

        $docId = $uploadRes->json('document.id');

        $this->get("/api/clients/{$client->id}/documents/{$docId}/download")
            ->assertOk();

        // Client portal user cannot download hidden document
        $clientUser = User::where('email', 'client@cbms.demo')->firstOrFail();
        Sanctum::actingAs($clientUser);
        $this->getJson("/api/clients/{$client->id}/documents/{$docId}/download")
            ->assertStatus(403);
    }

    public function test_role_isolation_on_crm_endpoints(): void
    {
        $client = Client::firstOrFail();

        // Finance manager can read but cannot create/update/archive
        $finance = User::where('email', 'finance@cbms.demo')->firstOrFail();
        Sanctum::actingAs($finance);
        $this->getJson('/api/clients')->assertOk();
        $this->postJson('/api/clients', ['name' => 'Blocked', 'type' => 'business'])->assertStatus(403);
        $this->deleteJson("/api/clients/{$client->id}")->assertStatus(403);

        // Employee & Client cannot access CRM staff endpoints
        foreach (['employee@cbms.demo', 'client@cbms.demo'] as $email) {
            Sanctum::actingAs(User::where('email', $email)->firstOrFail());
            $this->getJson('/api/clients')->assertStatus(403);
            $this->getJson("/api/clients/{$client->id}")->assertStatus(403);
        }
    }
}
