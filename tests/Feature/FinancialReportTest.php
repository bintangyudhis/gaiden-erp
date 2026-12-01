<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Services\FinancialReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialReportTest extends TestCase
{
    use RefreshDatabase;

    protected Account $kas;

    protected Account $bank;

    protected Account $peralatan;

    protected Account $hutang;

    protected Account $modal;

    protected Account $pendapatan;

    protected Account $bebanGaji;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kas = Account::create(['code' => '1102', 'name' => 'Kas di Tangan', 'type' => Account::TYPE_ASSET]);
        $this->bank = Account::create(['code' => '1201', 'name' => 'Bank BCA', 'type' => Account::TYPE_ASSET]);
        $this->peralatan = Account::create(['code' => '1501', 'name' => 'Peralatan Kantor', 'type' => Account::TYPE_ASSET]);
        $this->hutang = Account::create(['code' => '2100', 'name' => 'Hutang Usaha', 'type' => Account::TYPE_LIABILITY]);
        $this->modal = Account::create(['code' => '3100', 'name' => 'Modal Pemilik', 'type' => Account::TYPE_EQUITY]);
        $this->pendapatan = Account::create(['code' => '4100', 'name' => 'Pendapatan Penjualan', 'type' => Account::TYPE_REVENUE]);
        $this->bebanGaji = Account::create(['code' => '5200', 'name' => 'Beban Gaji', 'type' => Account::TYPE_EXPENSE]);
    }

    protected function buatJurnalDiposting(array $baris, ?string $tanggal = null): JournalEntry
    {
        // Tanggal bawaan adalah hari ini: laporan diuji pada periode
        // bulan berjalan, jadi jurnal contoh harus selalu jatuh di
        // bulan yang sama dengan tanggal pengujian dijalankan.
        $jurnal = JournalEntry::create([
            'date' => $tanggal ?? today()->toDateString(),
            'description' => 'Jurnal uji laporan',
            'status' => JournalEntry::STATUS_DRAFT,
        ]);

        foreach ($baris as $barisData) {
            JournalEntryLine::create(array_merge(['journal_entry_id' => $jurnal->id], $barisData));
        }

        $jurnal->post();

        return $jurnal->fresh();
    }

    protected function setoranModal(): void
    {
        $this->buatJurnalDiposting([
            ['account_id' => $this->kas->id, 'debit' => 2000000, 'credit' => 0],
            ['account_id' => $this->modal->id, 'debit' => 0, 'credit' => 2000000],
        ]);
    }

    public function test_neraca_seimbang_setelah_setoran_modal(): void
    {
        $this->setoranModal();

        $neraca = FinancialReportService::neraca(today());

        $this->assertSame(2000000.0, $neraca['total_aset']);
        $this->assertSame(0.0, $neraca['total_kewajiban']);
        $this->assertSame(2000000.0, $neraca['total_ekuitas']);
        $this->assertSame(0.0, $neraca['laba_berjalan']);
        $this->assertSame(2000000.0, $neraca['total_kewajiban_ekuitas']);
        $this->assertTrue($neraca['seimbang']);
    }

    public function test_neraca_memasukkan_laba_berjalan_dari_penjualan(): void
    {
        $this->setoranModal();

        $this->buatJurnalDiposting([
            ['account_id' => $this->kas->id, 'debit' => 500000, 'credit' => 0],
            ['account_id' => $this->pendapatan->id, 'debit' => 0, 'credit' => 500000],
        ]);

        $neraca = FinancialReportService::neraca(today());

        $this->assertSame(2500000.0, $neraca['total_aset']);
        $this->assertSame(500000.0, $neraca['laba_berjalan']);
        $this->assertSame(2500000.0, $neraca['total_kewajiban_ekuitas']);
        $this->assertTrue($neraca['seimbang']);
    }

    public function test_neraca_mengabaikan_jurnal_draft(): void
    {
        $jurnal = JournalEntry::create([
            'date' => today(),
            'description' => 'Jurnal draft',
            'status' => JournalEntry::STATUS_DRAFT,
        ]);

        JournalEntryLine::create(['journal_entry_id' => $jurnal->id, 'account_id' => $this->kas->id, 'debit' => 900000, 'credit' => 0]);
        JournalEntryLine::create(['journal_entry_id' => $jurnal->id, 'account_id' => $this->modal->id, 'debit' => 0, 'credit' => 900000]);

        $neraca = FinancialReportService::neraca(today());

        $this->assertSame(0.0, $neraca['total_aset']);
        $this->assertTrue($neraca['seimbang']);
    }

    public function test_laba_rugi_menghitung_laba_bersih_periode(): void
    {
        $this->buatJurnalDiposting([
            ['account_id' => $this->kas->id, 'debit' => 500000, 'credit' => 0],
            ['account_id' => $this->pendapatan->id, 'debit' => 0, 'credit' => 500000],
        ]);

        $this->buatJurnalDiposting([
            ['account_id' => $this->bebanGaji->id, 'debit' => 200000, 'credit' => 0],
            ['account_id' => $this->hutang->id, 'debit' => 0, 'credit' => 200000],
        ]);

        $laporan = FinancialReportService::labaRugi(today()->copy()->startOfMonth(), today());

        $this->assertSame(500000.0, $laporan['total_pendapatan']);
        $this->assertSame(200000.0, $laporan['total_beban']);
        $this->assertSame(300000.0, $laporan['laba_bersih']);
    }

    public function test_laba_rugi_mengabaikan_jurnal_di_luar_periode(): void
    {
        $this->buatJurnalDiposting([
            ['account_id' => $this->kas->id, 'debit' => 700000, 'credit' => 0],
            ['account_id' => $this->pendapatan->id, 'debit' => 0, 'credit' => 700000],
        ], '2026-10-10');

        $laporan = FinancialReportService::labaRugi(today()->copy()->startOfMonth(), today());

        $this->assertSame(0.0, $laporan['total_pendapatan']);
        $this->assertSame(0.0, $laporan['laba_bersih']);
    }

    public function test_arus_kas_mengelompokkan_operasi_investasi_pendanaan(): void
    {
        $this->setoranModal();

        $this->buatJurnalDiposting([
            ['account_id' => $this->kas->id, 'debit' => 500000, 'credit' => 0],
            ['account_id' => $this->pendapatan->id, 'debit' => 0, 'credit' => 500000],
        ]);

        $this->buatJurnalDiposting([
            ['account_id' => $this->peralatan->id, 'debit' => 800000, 'credit' => 0],
            ['account_id' => $this->kas->id, 'debit' => 0, 'credit' => 800000],
        ]);

        $laporan = FinancialReportService::arusKas(today()->copy()->startOfMonth(), today());

        $this->assertSame(0.0, $laporan['saldo_awal']);
        $this->assertSame(500000.0, $laporan['total_operasi']);
        $this->assertSame(-800000.0, $laporan['total_investasi']);
        $this->assertSame(2000000.0, $laporan['total_pendanaan']);
        $this->assertSame(1700000.0, $laporan['arus_bersih']);
        $this->assertSame(1700000.0, $laporan['saldo_akhir']);
        $this->assertSame(1700000.0, $laporan['saldo_akhir_akun']);
        $this->assertTrue($laporan['cocok']);
    }

    public function test_arus_kas_mengabaikan_pindah_kas_internal(): void
    {
        $this->setoranModal();

        $this->buatJurnalDiposting([
            ['account_id' => $this->bank->id, 'debit' => 300000, 'credit' => 0],
            ['account_id' => $this->kas->id, 'debit' => 0, 'credit' => 300000],
        ]);

        $laporan = FinancialReportService::arusKas(today()->copy()->startOfMonth(), today());

        $this->assertSame(0.0, $laporan['total_operasi']);
        $this->assertSame(0.0, $laporan['total_investasi']);
        $this->assertSame(2000000.0, $laporan['total_pendanaan']);
        $this->assertSame(2000000.0, $laporan['saldo_akhir']);
        $this->assertTrue($laporan['cocok']);
    }
}
