<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\PurchaseInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PurchaseInvoiceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function buatInvoice(string $number, string $status, float $total = 832500): PurchaseInvoice
    {
        $supplier = Contact::firstOrCreate(
            ['code' => 'PMS-0001'],
            ['type' => Contact::TYPE_SUPPLIER, 'name' => 'PT Sumber Elektronik', 'is_active' => true],
        );

        return PurchaseInvoice::create([
            'number' => $number,
            'contact_id' => $supplier->id,
            'date' => today(),
            'status' => $status,
            'subtotal' => $total,
            'discount' => 0,
            'tax' => 0,
            'total' => $total,
        ]);
    }

    public function test_api_invoice_pembelian_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/v1/pembelian/invoice')->assertUnauthorized();
    }

    public function test_api_daftar_invoice_pembelian_dengan_token(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->buatInvoice('PIN-202611-0001', PurchaseInvoice::STATUS_PAID);
        $this->buatInvoice('PIN-202611-0002', PurchaseInvoice::STATUS_DRAFT);

        $response = $this->getJson('/api/v1/pembelian/invoice');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
        $this->assertSame('PT Sumber Elektronik', $response->json('data.0.contact.name'));
    }

    public function test_api_daftar_invoice_pembelian_bisa_difilter_status(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->buatInvoice('PIN-202611-0001', PurchaseInvoice::STATUS_PAID);
        $this->buatInvoice('PIN-202611-0002', PurchaseInvoice::STATUS_DRAFT);

        $response = $this->getJson('/api/v1/pembelian/invoice?status=lunas');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('PIN-202611-0001', $response->json('data.0.number'));
    }

    public function test_api_daftar_invoice_pembelian_bisa_dicari_nomor(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->buatInvoice('PIN-202611-0001', PurchaseInvoice::STATUS_PAID);
        $this->buatInvoice('PIN-202611-0002', PurchaseInvoice::STATUS_DRAFT);

        $response = $this->getJson('/api/v1/pembelian/invoice?search=0002');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('PIN-202611-0002', $response->json('data.0.number'));
    }
}
