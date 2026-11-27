<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PurchaseApiTest extends TestCase
{
    use RefreshDatabase;

    protected function buatPurchaseOrder(string $number, string $status, float $total = 832500): PurchaseOrder
    {
        $supplier = Contact::firstOrCreate(
            ['code' => 'PMS-0001'],
            ['type' => Contact::TYPE_SUPPLIER, 'name' => 'PT Sumber Elektronik', 'is_active' => true],
        );

        return PurchaseOrder::create([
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

    public function test_api_pembelian_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/v1/pembelian')->assertUnauthorized();
    }

    public function test_api_daftar_purchase_order_dengan_token(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->buatPurchaseOrder('PO-202611-0001', PurchaseOrder::STATUS_APPROVED);
        $this->buatPurchaseOrder('PO-202611-0002', PurchaseOrder::STATUS_SENT);

        $response = $this->getJson('/api/v1/pembelian');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
        $this->assertSame('PT Sumber Elektronik', $response->json('data.0.contact.name'));
    }

    public function test_api_daftar_purchase_order_bisa_difilter_status(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->buatPurchaseOrder('PO-202611-0001', PurchaseOrder::STATUS_APPROVED);
        $this->buatPurchaseOrder('PO-202611-0002', PurchaseOrder::STATUS_SENT);

        $response = $this->getJson('/api/v1/pembelian?status=disetujui');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('PO-202611-0001', $response->json('data.0.number'));
    }

    public function test_api_daftar_purchase_order_bisa_dicari_nomor(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->buatPurchaseOrder('PO-202611-0001', PurchaseOrder::STATUS_APPROVED);
        $this->buatPurchaseOrder('PO-202611-0002', PurchaseOrder::STATUS_SENT);

        $response = $this->getJson('/api/v1/pembelian?search=0002');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('PO-202611-0002', $response->json('data.0.number'));
    }
}
