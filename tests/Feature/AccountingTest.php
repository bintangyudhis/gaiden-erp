<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Services\LedgerService;
use Database\Seeders\AccountingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AccountingTest extends TestCase
{
    use RefreshDatabase;

    protected Account $kas;

    protected Account $modal;

    protected Account $pendapatan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kas = Account::create(['code' => '1101', 'name' => 'Kas Kecil', 'type' => Account::TYPE_ASSET]);
        $this->modal = Account::create(['code' => '3100', 'name' => 'Modal Pemilik', 'type' => Account::TYPE_EQUITY]);
        $this->pendapatan = Account::create(['code' => '4100', 'name' => 'Pendapatan Penjualan', 'type' => Account::TYPE_REVENUE]);
    }

    protected function buatJurnal(array $baris, string $status = JournalEntry::STATUS_DRAFT): JournalEntry
    {
        $jurnal = JournalEntry::create([
            'date' => today(),
            'description' => 'Jurnal uji',
            'status' => $status,
        ]);

        foreach ($baris as $barisData) {
            JournalEntryLine::create(array_merge(['journal_entry_id' => $jurnal->id], $barisData));
        }

        return $jurnal->fresh();
    }

    public function test_saldo_normal_diisi_otomatis_dari_jenis_akun(): void
    {
        $this->assertSame(Account::NORMAL_DEBIT, $this->kas->normal_balance);
        $this->assertSame(Account::NORMAL_CREDIT, $this->modal->normal_balance);
        $this->assertSame(Account::NORMAL_CREDIT, $this->pendapatan->normal_balance);
    }

    public function test_akun_induk_terdeteksi_dari_anaknya(): void
    {
        $induk = Account::create(['code' => '1100', 'name' => 'Kas', 'type' => Account::TYPE_ASSET]);
        $this->kas->update(['parent_id' => $induk->id]);

        $this->assertTrue($induk->fresh()->isHeader());
        $this->assertFalse($this->kas->fresh()->isHeader());
    }

    public function test_jurnal_seimbang_bisa_diposting(): void
    {
        $jurnal = $this->buatJurnal([
            ['account_id' => $this->kas->id, 'debit' => 500000, 'credit' => 0],
            ['account_id' => $this->modal->id, 'debit' => 0, 'credit' => 500000],
        ]);

        $this->assertTrue($jurnal->isBalanced());

        $jurnal->post();

        $this->assertSame(JournalEntry::STATUS_POSTED, $jurnal->fresh()->status);
        $this->assertNotNull($jurnal->fresh()->posted_at);
    }

    public function test_jurnal_tidak_seimbang_tidak_bisa_diposting(): void
    {
        $jurnal = $this->buatJurnal([
            ['account_id' => $this->kas->id, 'debit' => 500000, 'credit' => 0],
            ['account_id' => $this->modal->id, 'debit' => 0, 'credit' => 400000],
        ]);

        $this->assertFalse($jurnal->isBalanced());
        $this->expectException(LogicException::class);

        $jurnal->post();
    }

    public function test_jurnal_tanpa_baris_tidak_bisa_diposting(): void
    {
        $jurnal = JournalEntry::create([
            'date' => today(),
            'description' => 'Jurnal kosong',
            'status' => JournalEntry::STATUS_DRAFT,
        ]);

        $this->expectException(LogicException::class);

        $jurnal->post();
    }

    public function test_jurnal_yang_sudah_diposting_tidak_bisa_diposting_lagi(): void
    {
        $jurnal = $this->buatJurnal([
            ['account_id' => $this->kas->id, 'debit' => 100000, 'credit' => 0],
            ['account_id' => $this->modal->id, 'debit' => 0, 'credit' => 100000],
        ]);

        $jurnal->post();

        $this->expectException(LogicException::class);

        $jurnal->post();
    }

    public function test_jurnal_yang_sudah_diposting_tidak_bisa_dibatalkan(): void
    {
        $jurnal = $this->buatJurnal([
            ['account_id' => $this->kas->id, 'debit' => 100000, 'credit' => 0],
            ['account_id' => $this->modal->id, 'debit' => 0, 'credit' => 100000],
        ]);

        $jurnal->post();

        $this->expectException(LogicException::class);

        $jurnal->cancel();
    }

    public function test_saldo_akun_hanya_dari_jurnal_yang_sudah_diposting(): void
    {
        $this->buatJurnal([
            ['account_id' => $this->kas->id, 'debit' => 200000, 'credit' => 0],
            ['account_id' => $this->modal->id, 'debit' => 0, 'credit' => 200000],
        ]);

        $this->assertSame(0.0, $this->kas->fresh()->balance());

        $jurnal = $this->buatJurnal([
            ['account_id' => $this->kas->id, 'debit' => 300000, 'credit' => 0],
            ['account_id' => $this->pendapatan->id, 'debit' => 0, 'credit' => 300000],
        ]);
        $jurnal->post();

        $this->assertSame(300000.0, $this->kas->fresh()->balance());
        $this->assertSame(300000.0, $this->pendapatan->fresh()->balance());
        $this->assertSame(0.0, $this->modal->fresh()->balance());
    }

    public function test_buku_besar_menghitung_saldo_berjalan(): void
    {
        $jurnal = $this->buatJurnal([
            ['account_id' => $this->kas->id, 'debit' => 1000000, 'credit' => 0],
            ['account_id' => $this->modal->id, 'debit' => 0, 'credit' => 1000000],
        ]);
        $jurnal->post();

        $jurnalKedua = $this->buatJurnal([
            ['account_id' => $this->kas->id, 'debit' => 0, 'credit' => 250000],
            ['account_id' => $this->pendapatan->id, 'debit' => 0, 'credit' => 250000],
        ]);

        // Jurnal kedua sengaja tidak seimbang agar tidak bisa diposting,
        // jadi buku besar hanya berisi jurnal pertama.
        $this->assertFalse($jurnalKedua->isBalanced());

        $bukuBesar = LedgerService::ledger($this->kas->fresh());

        $this->assertSame(0.0, $bukuBesar['opening_balance']);
        $this->assertCount(1, $bukuBesar['entries']);
        $this->assertSame(1000000.0, $bukuBesar['entries'][0]['balance']);
        $this->assertSame(1000000.0, $bukuBesar['closing_balance']);
    }

    public function test_neraca_saldo_seimbang_setelah_posting(): void
    {
        $jurnal = $this->buatJurnal([
            ['account_id' => $this->kas->id, 'debit' => 750000, 'credit' => 0],
            ['account_id' => $this->modal->id, 'debit' => 0, 'credit' => 750000],
        ]);
        $jurnal->post();

        $total = LedgerService::trialBalanceTotals();

        $this->assertSame(750000.0, $total['debit']);
        $this->assertSame(750000.0, $total['credit']);
        $this->assertTrue($total['balanced']);
    }

    public function test_seeder_bagan_akun_membuat_akun_dan_jurnal_contoh(): void
    {
        $this->seed(AccountingSeeder::class);

        $this->assertSame(29, Account::count());
        $this->assertNotNull(Account::where('code', '1101')->first());
        $this->assertNotNull(Account::where('code', '2300')->first());

        $jurnal = JournalEntry::where('reference_number', 'MODAL-AWAL')->first();

        $this->assertNotNull($jurnal);
        $this->assertSame(JournalEntry::STATUS_POSTED, $jurnal->status);
        $this->assertSame(10000000.0, Account::where('code', '1102')->first()->balance());
    }
}
