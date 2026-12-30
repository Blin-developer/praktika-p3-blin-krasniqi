<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\ProductService;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\ClientSeeder;
use Database\Seeders\CompanySettingSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContractAndInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleSeeder::class,
            CompanySettingSeeder::class,
            UserSeeder::class,
            ClientSeeder::class,
            CatalogSeeder::class,
        ]);
    }

    public function test_contract_creation_status_history_and_expiring_filter(): void
    {
        $sales = User::where('email', 'sales@cbms.demo')->firstOrFail();
        $client = Client::firstOrFail();
        Sanctum::actingAs($sales);

        $res = $this->postJson('/api/contracts', [
            'client_id' => $client->id,
            'title' => 'Kontratë Testuese',
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => now()->addDays(15)->toDateString(),
            'value' => 1500.00,
            'status' => 'active',
            'is_visible_to_client' => true,
        ])->assertStatus(201);

        $contractId = $res->json('contract.id');

        $this->getJson('/api/contracts?expiring_soon=1')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->putJson("/api/contracts/{$contractId}", [
            'status' => 'completed',
            'status_comment' => 'Përfunduar me sukses',
        ])->assertOk()
            ->assertJsonPath('contract.status', 'completed')
            ->assertJsonCount(2, 'contract.history');
    }

    public function test_approved_quotation_converts_idempotently_to_invoice_and_blocks_non_approved(): void
    {
        $sales = User::where('email', 'sales@cbms.demo')->firstOrFail();
        $finance = User::where('email', 'finance@cbms.demo')->firstOrFail();
        $client = Client::firstOrFail();
        $item = ProductService::where('is_active', true)->firstOrFail();

        Sanctum::actingAs($sales);
        $quoRes = $this->postJson('/api/quotations', [
            'client_id' => $client->id,
            'issue_date' => now()->toDateString(),
            'valid_until' => now()->addDays(10)->toDateString(),
            'items' => [['product_service_id' => $item->id, 'quantity' => 2]],
        ])->assertStatus(201);

        $quoId = $quoRes->json('quotation.id');

        // Draft quotation cannot be converted
        $this->postJson("/api/quotations/{$quoId}/convert-to-invoice")->assertStatus(422);

        // Send and approve
        $this->postJson("/api/quotations/{$quoId}/send")->assertOk();
        $this->postJson("/api/quotations/{$quoId}/approve")->assertOk();

        // T06: Convert twice -> only one invoice created
        Sanctum::actingAs($finance);
        $first = $this->postJson("/api/quotations/{$quoId}/convert-to-invoice")
            ->assertStatus(201)
            ->assertJsonPath('already_existed', false);

        $second = $this->postJson("/api/quotations/{$quoId}/convert-to-invoice")
            ->assertOk()
            ->assertJsonPath('already_existed', true);

        $this->assertSame($first->json('invoice.id'), $second->json('invoice.id'));
        $this->assertSame(1, Invoice::where('quotation_id', $quoId)->count());
    }

    public function test_invoice_issuance_atomic_numbering_cancellation_and_pdf(): void
    {
        $finance = User::where('email', 'finance@cbms.demo')->firstOrFail();
        $client = Client::firstOrFail();
        $item = ProductService::where('is_active', true)->firstOrFail();

        Sanctum::actingAs($finance);

        // Create two draft invoices
        $inv1 = $this->postJson('/api/invoices', [
            'client_id' => $client->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
            'items' => [['product_service_id' => $item->id, 'quantity' => 1]],
        ])->assertStatus(201)->json('invoice.id');

        $inv2 = $this->postJson('/api/invoices', [
            'client_id' => $client->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
            'items' => [['product_service_id' => $item->id, 'quantity' => 2]],
        ])->assertStatus(201)->json('invoice.id');

        // T07: Issue both -> unique sequential numbers
        $res1 = $this->postJson("/api/invoices/{$inv1}/issue")->assertOk();
        $res2 = $this->postJson("/api/invoices/{$inv2}/issue")->assertOk();

        $num1 = $res1->json('invoice.invoice_number');
        $num2 = $res2->json('invoice.invoice_number');
        $this->assertNotEmpty($num1);
        $this->assertNotEmpty($num2);
        $this->assertNotSame($num1, $num2);

        // Issued invoice cannot be edited directly
        $this->putJson("/api/invoices/{$inv1}", [
            'client_id' => $client->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
            'items' => [['product_service_id' => $item->id, 'quantity' => 1]],
        ])->assertStatus(422);

        // PDF generation works
        $pdfRes = $this->get("/api/invoices/{$inv1}/pdf");
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // T11: Invoice with paid_amount > 0 cannot be cancelled
        Invoice::where('id', $inv1)->update(['paid_amount' => '10.00']);
        $this->postJson("/api/invoices/{$inv1}/cancel", ['reason' => 'Test'])->assertStatus(422);

        // Unpaid issued invoice can be cancelled
        $this->postJson("/api/invoices/{$inv2}/cancel", ['reason' => 'Gabim ne artikull'])
            ->assertOk()
            ->assertJsonPath('invoice.status', 'cancelled');
    }
}
