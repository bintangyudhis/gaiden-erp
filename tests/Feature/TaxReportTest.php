<?php

namespace Tests\Feature;

use App\Filament\Pages\LaporanPpnPage;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\User;
use App\Services\TaxReportService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaxReportTest extends TestCase
{
    use RefreshDatabase;

    protected Carbon $dari;

    protected Carbon $sampai;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dari = Carbon::parse('2026-11-01');
        $this->sampai = Carbon::parse('2026-11-30');
    }

    public function test_ppn_keluaran_dari_invoice_terkirim_dan_lunas(): void
    {
        SalesInvoice::factory()->create(['date' => '2026-11-10', 'status' => SalesInvoice::STATUS_SENT, 'tax' => 110000]);
        SalesInvoice::factory()->create(['date' => '2026-11-12', 'status' => SalesInvoice::STATUS_PAID, 'tax' => 55000]);

        $laporan = TaxReportService::ringkasan($this->dari, $this->sampai);

        $this->assertSame(165000.0, $laporan['total_keluaran']);
        $this->assertCount(2, $laporan['keluaran']);
    }

    public function test_invoice_draft_dan_batal_tidak_dihitung(): void
    {
        SalesInvoice::factory()->create(['date' => '2026-11-10', 'status' => SalesInvoice::STATUS_DRAFT, 'tax' => 110000]);
        SalesInvoice::factory()->create(['date' => '2026-11-10', 'status' => SalesInvoice::STATUS_CANCELLED, 'tax' => 110000]);
        PurchaseInvoice::factory()->create(['date' => '2026-11-10', 'status' => PurchaseInvoice::STATUS_DRAFT, 'tax' => 110000]);

        $laporan = TaxReportService::ringkasan($this->dari, $this->sampai);

        $this->assertSame(0.0, $laporan['total_keluaran']);
        $this->assertSame(0.0, $laporan['total_masukan']);
    }

    public function test_retur_yang_disetujui_mengurangi_pajak(): void
    {
        SalesInvoice::factory()->create(['date' => '2026-11-10', 'status' => SalesInvoice::STATUS_PAID, 'tax' => 110000]);
        SalesReturn::factory()->create(['date' => '2026-11-15', 'status' => SalesReturn::STATUS_APPROVED, 'tax' => 11000]);
        SalesReturn::factory()->create(['date' => '2026-11-16', 'status' => SalesReturn::STATUS_DRAFT, 'tax' => 99000]);

        PurchaseInvoice::factory()->create(['date' => '2026-11-08', 'status' => PurchaseInvoice::STATUS_SENT, 'tax' => 220000]);
        PurchaseReturn::factory()->create(['date' => '2026-11-20', 'status' => PurchaseReturn::STATUS_APPROVED, 'tax' => 22000]);

        $laporan = TaxReportService::ringkasan($this->dari, $this->sampai);

        $this->assertSame(99000.0, $laporan['total_keluaran']);
        $this->assertSame(198000.0, $laporan['total_masukan']);
    }

    public function test_dokumen_di_luar_masa_tidak_dihitung(): void
    {
        SalesInvoice::factory()->create(['date' => '2026-10-31', 'status' => SalesInvoice::STATUS_PAID, 'tax' => 110000]);
        SalesInvoice::factory()->create(['date' => '2026-12-01', 'status' => SalesInvoice::STATUS_PAID, 'tax' => 110000]);

        $laporan = TaxReportService::ringkasan($this->dari, $this->sampai);

        $this->assertSame(0.0, $laporan['total_keluaran']);
    }

    public function test_kurang_bayar_dan_lebih_bayar(): void
    {
        SalesInvoice::factory()->create(['date' => '2026-11-10', 'status' => SalesInvoice::STATUS_PAID, 'tax' => 300000]);
        PurchaseInvoice::factory()->create(['date' => '2026-11-10', 'status' => PurchaseInvoice::STATUS_PAID, 'tax' => 100000]);

        $laporan = TaxReportService::ringkasan($this->dari, $this->sampai);

        $this->assertSame(200000.0, $laporan['selisih']);
        $this->assertSame(200000.0, $laporan['kurang_bayar']);
        $this->assertSame(0.0, $laporan['lebih_bayar']);

        PurchaseInvoice::factory()->create(['date' => '2026-11-11', 'status' => PurchaseInvoice::STATUS_PAID, 'tax' => 500000]);

        $laporan = TaxReportService::ringkasan($this->dari, $this->sampai);

        $this->assertSame(-300000.0, $laporan['selisih']);
        $this->assertSame(0.0, $laporan['kurang_bayar']);
        $this->assertSame(300000.0, $laporan['lebih_bayar']);
    }

    public function test_halaman_laporan_ppn_mengikuti_izin_akuntansi(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $manajer = User::factory()->create();
        $manajer->assignRole('Manajer');
        $this->actingAs($manajer);
        $this->assertTrue(LaporanPpnPage::canAccess());

        $kasir = User::factory()->create();
        $kasir->assignRole('Kasir');
        $this->actingAs($kasir);
        $this->assertFalse(LaporanPpnPage::canAccess());
    }
}
