<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ProductService;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\ClientSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogAndQuotationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleSeeder::class,
            UserSeeder::class,
            ClientSeeder::class,
            CatalogSeeder::class,
        ]);
    }

    public function test_inactive_catalog_item_cannot_be_added_to_quotation(): void
    {
        $sales = User::where('email', 'sales@cbms.demo')->firstOrFail();
        $client = Client::firstOrFail();
        $item = ProductService::firstOrFail();
        $item->update(['is_active' => false]);

        Sanctum::actingAs($sales);

        $this->postJson('/api/quotations', [
            'client_id' => $client->id,
            'issue_date' => now()->toDateString(),
            'valid_until' => now()->addDays(10)->toDateString(),
            'items' => [
                ['product_service_id' => $item->id, 'quantity' => 1],
            ],
        ])->assertStatus(422);
    }

    public function test_quotation_lifecycle_price_snapshot_and_versioning(): void
    {
        $sales = User::where('email', 'sales@cbms.demo')->firstOrFail();
        $client = Client::where('email', 'contact@technova.demo')->firstOrFail();
        $webItem = ProductService::where('code', 'SRV-WEB-01')->firstOrFail();

        Sanctum::actingAs($sales);

        $createRes = $this->postJson('/api/quotations', [
            'client_id' => $client->id,
            'issue_date' => now()->toDateString(),
            'valid_until' => now()->addDays(15)->toDateString(),
            'discount_percent' => 10,
            'items' => [
                ['product_service_id' => $webItem->id, 'quantity' => 1],
            ],
        ])->assertStatus(201);

        $quoId = $createRes->json('quotation.id');
        // 800 - 10% (80) = 720 net + 18% (129.60) = 849.60
        $this->assertSame('849.60', $createRes->json('quotation.total'));

        // Send quotation
        $this->postJson("/api/quotations/{$quoId}/send")->assertOk();

        // T08: Changing catalog price does NOT change sent quotation snapshot
        $webItem->update(['price' => 1200.00]);
        $this->assertSame('849.60', Quotation::findOrFail($quoId)->total);

        // Sent quotation cannot be edited directly
        $this->putJson("/api/quotations/{$quoId}", [
            'client_id' => $client->id,
            'issue_date' => now()->toDateString(),
            'valid_until' => now()->addDays(15)->toDateString(),
            'items' => [['product_service_id' => $webItem->id, 'quantity' => 1]],
        ])->assertStatus(422);

        // New version creates draft v2
        $this->postJson("/api/quotations/{$quoId}/new-version")
            ->assertStatus(201)
            ->assertJsonPath('quotation.version', 2)
            ->assertJsonPath('quotation.status', 'draft');

        // Client portal user approves own sent quotation
        $clientUser = User::where('email', 'client@cbms.demo')->firstOrFail();
        Sanctum::actingAs($clientUser);
        $this->postJson("/api/quotations/{$quoId}/approve")
            ->assertOk()
            ->assertJsonPath('quotation.status', 'approved');
    }

    public function test_expired_quotation_cannot_be_approved_or_rejected(): void
    {
        $sales = User::where('email', 'sales@cbms.demo')->firstOrFail();
        $client = Client::firstOrFail();
        $item = ProductService::where('is_active', true)->firstOrFail();

        Sanctum::actingAs($sales);

        $createRes = $this->postJson('/api/quotations', [
            'client_id' => $client->id,
            'issue_date' => now()->subDays(20)->toDateString(),
            'valid_until' => now()->subDays(5)->toDateString(),
            'items' => [['product_service_id' => $item->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $quoId = $createRes->json('quotation.id');
        $this->postJson("/api/quotations/{$quoId}/send")->assertOk();

        // T05: Approval after expiration is rejected
        $this->postJson("/api/quotations/{$quoId}/approve")->assertStatus(422);
        $this->postJson("/api/quotations/{$quoId}/reject", ['reason' => 'Late'])->assertStatus(422);
    }
}
