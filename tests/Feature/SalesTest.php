<?php

namespace Tests\Feature;

use App\Filament\Widgets\SalesStatsWidget;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\SalesCalculator;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use RefreshDatabase;

    protected Contact $customer;

    protected Product $kabel;

    protected Product $kertas;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::create(['code' => 'CBG-PST', 'name' => 'Kantor Pusat', 'is_active' => true]);
        Warehouse::create(['branch_id' => $branch->id, 'code' => 'GDG-UTM', 'name' => 'Gudang Utama', 'is_active' => true]);
        $pcs = Unit::create(['code' => 'PCS', 'name' => 'Buah', 'symbol' => 'pcs', 'is_active' => true]);
        $category = ProductCategory::create(['code' => 'KTG-ELK', 'name' => 'Elektronik', 'is_active' => true]);

        $this->customer = Contact::create([
            'type' => Contact::TYPE_CUSTOMER,
            'code' => 'PLG-0001',
            'name' => 'Toko Sinar Jaya',
            'is_active' => true,
        ]);
        $this->kabel = Product::create([
            'category_id' => $category->id, 'unit_id' => $pcs->id, 'sku' => 'PRD-0001',
            'name' => 'Kabel USB-C 1 Meter', 'purchase_price' => 15000, 'sale_price' => 25000, 'is_active' => true,
        ]);
        $this->kertas = Product::create([
            'category_id' => $category->id, 'unit_id' => $pcs->id, 'sku' => 'PRD-0002',
            'name' => 'Kertas HVS A4', 'purchase_price' => 45000, 'sale_price' => 55000, 'is_active' => true,
        ]);
    }

    protected function buatPenawaran(string $status = Quotation::STATUS_SENT): Quotation
    {
        $totals = SalesCalculator::calculate([
            ['qty' => 10, 'unit_price' => 25000, 'discount' => 0],
            ['qty' => 5, 'unit_price' => 55000, 'discount' => 25000],
        ]);

        $quotation = Quotation::create([
            'contact_id' => $this->customer->id,
            'date' => today(),
            'status' => $status,
            ...$totals,
        ]);

        QuotationItem::create([
            'quotation_id' => $quotation->id, 'product_id' => $this->kabel->id,
            'qty' => 10, 'unit_price' => 25000, 'discount' => 0,
        ]);
        QuotationItem::create([
            'quotation_id' => $quotation->id, 'product_id' => $this->kertas->id,
            'qty' => 5, 'unit_price' => 55000, 'discount' => 25000,
        ]);

        return $quotation->fresh();
    }

    public function test_nomor_dokumen_otomatis_berformat_awalan_bulan_urut(): void
    {
        $quotation = $this->buatPenawaran();

        $this->assertSame('QTN-'.now()->format('Ym').'-0001', $quotation->number);
        $this->assertSame('500000.00', $quotation->subtotal);
        $this->assertSame('55000.00', $quotation->tax);
        $this->assertSame('555000.00', $quotation->total);
    }

    public function test_alur_penawaran_ke_order_ke_invoice_ke_lunas(): void
    {
        $quotation = $this->buatPenawaran();

        $order = $quotation->approve();

        $this->assertSame('SO-'.now()->format('Ym').'-0001', $order->number);
        $this->assertSame(SalesOrder::STATUS_DRAFT, $order->status);
        $this->assertSame($quotation->id, $order->quotation_id);
        $this->assertSame('555000.00', $order->total);
        $this->assertCount(2, $order->items);
        $this->assertSame(Quotation::STATUS_APPROVED, $quotation->fresh()->status);

        $invoice = $order->confirm();

        $this->assertSame('INV-'.now()->format('Ym').'-0001', $invoice->number);
        $this->assertSame(SalesInvoice::STATUS_DRAFT, $invoice->status);
        $this->assertSame($order->id, $invoice->sales_order_id);
        $this->assertSame('555000.00', $invoice->total);
        $this->assertCount(2, $invoice->items);
        $this->assertTrue($invoice->isOutstanding());

        $invoice->markAsPaid();

        $this->assertSame(SalesInvoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertTrue($invoice->fresh()->isPaid());
        $this->assertFalse($invoice->fresh()->isOutstanding());
        $this->assertNotNull($invoice->fresh()->paid_at);
    }

    public function test_penawaran_yang_sudah_disetujui_tidak_bisa_disetujui_lagi(): void
    {
        $quotation = $this->buatPenawaran();
        $quotation->approve();

        $this->expectException(LogicException::class);

        $quotation->fresh()->approve();
    }

    public function test_invoice_lunas_tidak_bisa_ditandai_lunas_lagi(): void
    {
        $invoice = $this->buatPenawaran()->approve()->confirm();
        $invoice->markAsPaid();

        $this->expectException(LogicException::class);

        $invoice->fresh()->markAsPaid();
    }

    public function test_retur_disetujui_dan_tidak_bisa_diubah_lagi(): void
    {
        $invoice = $this->buatPenawaran()->approve()->confirm();
        $invoice->markAsPaid();

        $retur = SalesReturn::create([
            'sales_invoice_id' => $invoice->id,
            'contact_id' => $this->customer->id,
            'date' => today(),
            'status' => SalesReturn::STATUS_DRAFT,
            'subtotal' => 50000,
            'discount' => 0,
            'tax' => 5500,
            'total' => 55500,
        ]);

        SalesReturnItem::create([
            'sales_return_id' => $retur->id, 'product_id' => $this->kabel->id,
            'qty' => 2, 'unit_price' => 25000, 'discount' => 0,
        ]);

        $this->assertSame('RTJ-'.now()->format('Ym').'-0001', $retur->number);

        $retur->approve();

        $this->assertSame(SalesReturn::STATUS_APPROVED, $retur->fresh()->status);

        $this->expectException(LogicException::class);

        $retur->fresh()->approve();
    }

    public function test_hitung_ulang_dokumen_dari_item_tersimpan(): void
    {
        $quotation = $this->buatPenawaran();
        $quotation->update(['subtotal' => 0, 'tax' => 0, 'total' => 0]);

        SalesCalculator::recalculate($quotation->fresh());

        $this->assertSame('500000.00', $quotation->fresh()->subtotal);
        $this->assertSame('555000.00', $quotation->fresh()->total);
    }

    public function test_halaman_resource_penjualan_terbuka_untuk_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)->get('/admin/quotations')->assertOk();
        $this->actingAs($admin)->get('/admin/sales-orders')->assertOk();
        $this->actingAs($admin)->get('/admin/sales-invoices')->assertOk();
        $this->actingAs($admin)->get('/admin/sales-returns')->assertOk();
    }

    public function test_halaman_resource_penjualan_ditolak_untuk_pengguna_tanpa_izin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/quotations')->assertForbidden();
    }

    public function test_widget_penjualan_menampilkan_statistik(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->buatPenawaran();

        $this->actingAs($admin);

        Livewire::test(SalesStatsWidget::class)
            ->assertSee('Penjualan')
            ->assertSee('Invoice Lunas')
            ->assertSee('Piutang Berjalan')
            ->assertSee('Penawaran Menunggu');
    }
}
