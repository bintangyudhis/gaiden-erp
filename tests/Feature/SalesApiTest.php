<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\SalesInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SalesApiTest extends TestCase
{
    use RefreshDatabase;

    protected function buatInvoice(string $number, string $status, float $total = 100000): SalesInvoice
    {
        $customer = Contact::firstOrCreate(
            ['code' => 'PLG-0001'],
            ['type' => Contact::TYPE_CUSTOMER, 'name' => 'Toko Sinar Jaya', 'is_active' => true],
        );

        return SalesInvoice::create([
            'number' => $number,
            'contact_id' => $customer->id,
            'date' => today(),
            'status' => $status,
            'subtotal' => $total,
            'discount' => 0,
            'tax' => 0,
            'total' => $total,
        ]);
    }

    public function test_api_penjualan_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/v1/penjualan')->assertUnauthorized();
    }

    public function test_api_daftar_invoice_dengan_token(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->buatInvoice('INV-202611-0001', SalesInvoice::STATUS_PAID);
        $this->buatInvoice('INV-202611-0002', SalesInvoice::STATUS_SENT);

        $response = $this->getJson('/api/v1/penjualan');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
        $this->assertSame('Toko Sinar Jaya', $response->json('data.0.contact.name'));
    }

    public function test_api_daftar_invoice_bisa_difilter_status(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->buatInvoice('INV-202611-0001', SalesInvoice::STATUS_PAID);
        $this->buatInvoice('INV-202611-0002', SalesInvoice::STATUS_SENT);

        $response = $this->getJson('/api/v1/penjualan?status=lunas');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('INV-202611-0001', $response->json('data.0.number'));
    }

    public function test_api_daftar_invoice_bisa_dicari_nomor(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->buatInvoice('INV-202611-0001', SalesInvoice::STATUS_PAID);
        $this->buatInvoice('INV-202611-0002', SalesInvoice::STATUS_SENT);

        $response = $this->getJson('/api/v1/penjualan?search=0002');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('INV-202611-0002', $response->json('data.0.number'));
    }
}
