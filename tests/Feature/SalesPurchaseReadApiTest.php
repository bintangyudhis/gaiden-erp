<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseCalculator;
use App\Services\SalesCalculator;
use App\Support\ApiTokenAbilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesPurchaseReadApiTest extends TestCase
{
    use RefreshDatabase;

    protected Contact $customer;

    protected Contact $supplier;

    protected Product $kabel;

    protected Product $kertas;

    protected Quotation $penawaran;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::create(['code' => 'CBG-PST', 'name' => 'Kantor Pusat', 'is_active' => true]);
        Warehouse::create(['branch_id' => $branch->id, 'code' => 'GDG-UTM', 'name' => 'Gudang Utama', 'is_active' => true]);
        $pcs = Unit::create(['code' => 'PCS', 'name' => 'Buah', 'symbol' => 'pcs', 'is_active' => true]);
        $category = ProductCategory::create(['code' => 'KTG-ELK', 'name' => 'Elektronik', 'is_active' => true]);

        $this->customer = Contact::create([
            'type' => Contact::TYPE_CUSTOMER, 'code' => 'PLG-0001', 'name' => 'Toko Sinar Jaya', 'is_active' => true,
        ]);
        $this->supplier = Contact::create([
            'type' => Contact::TYPE_SUPPLIER, 'code' => 'PMS-0001', 'name' => 'PT Sumber Makmur', 'is_active' => true,
        ]);
        $this->kabel = Product::create([
            'category_id' => $category->id, 'unit_id' => $pcs->id, 'sku' => 'PRD-0001',
            'name' => 'Kabel USB-C 1 Meter', 'purchase_price' => 15000, 'sale_price' => 25000, 'is_active' => true,
        ]);
        $this->kertas = Product::create([
            'category_id' => $category->id, 'unit_id' => $pcs->id, 'sku' => 'PRD-0002',
            'name' => 'Kertas HVS A4', 'purchase_price' => 45000, 'sale_price' => 55000, 'is_active' => true,
        ]);

        $totals = SalesCalculator::calculate([
            ['qty' => 10, 'unit_price' => 25000, 'discount' => 0],
            ['qty' => 5, 'unit_price' => 55000, 'discount' => 25000],
        ]);

        $this->penawaran = Quotation::create([
            'contact_id' => $this->customer->id, 'date' => today(),
            'status' => Quotation::STATUS_SENT, ...$totals,
        ]);
        QuotationItem::create([
            'quotation_id' => $this->penawaran->id, 'product_id' => $this->kabel->id,
            'qty' => 10, 'unit_price' => 25000, 'discount' => 0,
        ]);
        QuotationItem::create([
            'quotation_id' => $this->penawaran->id, 'product_id' => $this->kertas->id,
            'qty' => 5, 'unit_price' => 55000, 'discount' => 25000,
        ]);
    }

    protected function sebagaiToken(array $abilities): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Tes', $abilities);

        $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken]);
    }

    public function test_api_penawaran_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/v1/penjualan/penawaran')->assertUnauthorized();
    }

    public function test_api_penawaran_bisa_difilter_status(): void
    {
        $this->sebagaiToken([ApiTokenAbilities::BACA_PENJUALAN]);

        $response = $this->getJson('/api/v1/penjualan/penawaran?status=dikirim');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame($this->penawaran->number, $response->json('data.0.number'));
        $this->assertSame('Toko Sinar Jaya', $response->json('data.0.contact.name'));
    }

    public function test_api_sales_order_dan_detailnya_memuat_item(): void
    {
        $order = $this->penawaran->approve();

        $this->sebagaiToken([ApiTokenAbilities::BACA_PENJUALAN]);

        $daftar = $this->getJson('/api/v1/penjualan/order');
        $daftar->assertOk();
        $this->assertCount(1, $daftar->json('data'));

        $detail = $this->getJson('/api/v1/penjualan/order/'.$order->id);
        $detail->assertOk();
        $this->assertSame($order->number, $detail->json('number'));
        $this->assertCount(2, $detail->json('items'));
        $this->assertSame('PRD-0001', $detail->json('items.0.product.sku'));
    }

    public function test_api_detail_purchase_order_memuat_item(): void
    {
        $totals = PurchaseCalculator::calculate([
            ['qty' => 20, 'unit_price' => 15000, 'discount' => 0],
            ['qty' => 10, 'unit_price' => 45000, 'discount' => 0],
        ]);

        $order = PurchaseOrder::create([
            'contact_id' => $this->supplier->id, 'date' => today(),
            'expected_date' => today()->addDays(3),
            'status' => PurchaseOrder::STATUS_SENT, ...$totals,
        ]);
        PurchaseOrderItem::create([
            'purchase_order_id' => $order->id, 'product_id' => $this->kabel->id,
            'qty' => 20, 'unit_price' => 15000, 'discount' => 0,
        ]);
        PurchaseOrderItem::create([
            'purchase_order_id' => $order->id, 'product_id' => $this->kertas->id,
            'qty' => 10, 'unit_price' => 45000, 'discount' => 0,
        ]);

        $this->sebagaiToken([ApiTokenAbilities::BACA_PEMBELIAN]);

        $detail = $this->getJson('/api/v1/pembelian/order/'.$order->id);

        $detail->assertOk();
        $this->assertSame($order->number, $detail->json('number'));
        $this->assertSame('PT Sumber Makmur', $detail->json('contact.name'));
        $this->assertCount(2, $detail->json('items'));
    }

    public function test_api_penjualan_ditolak_token_tanpa_kemampuan_penjualan(): void
    {
        $this->sebagaiToken([ApiTokenAbilities::BACA_STOK]);

        $this->getJson('/api/v1/penjualan/penawaran')->assertForbidden();
    }
}
