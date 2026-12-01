<?php

namespace Tests\Feature;

use App\Filament\Resources\CashBankAccounts\CashBankAccountResource;
use App\Filament\Resources\CashBankTransactions\CashBankTransactionResource;
use App\Models\Account;
use App\Models\CashBankAccount;
use App\Models\CashBankTransaction;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\CashBankService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CashBankTest extends TestCase
{
    use RefreshDatabase;

    protected Account $akunKas;

    protected Account $akunPendapatan;

    protected Account $akunBeban;

    protected CashBankAccount $kas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->akunKas = Account::create(['code' => '1102', 'name' => 'Kas di Tangan', 'type' => Account::TYPE_ASSET]);
        $this->akunPendapatan = Account::create(['code' => '4300', 'name' => 'Pendapatan Lain-lain', 'type' => Account::TYPE_REVENUE]);
        $this->akunBeban = Account::create(['code' => '5300', 'name' => 'Beban Sewa', 'type' => Account::TYPE_EXPENSE]);

        $this->kas = CashBankAccount::create([
            'account_id' => $this->akunKas->id,
            'name' => 'Kas di Tangan',
            'type' => CashBankAccount::TYPE_KAS,
            'opening_balance' => 1000000,
            'is_active' => true,
        ]);
    }

    public function test_saldo_awal_saja_tanpa_transaksi(): void
    {
        $this->assertSame(1000000.0, $this->kas->balance());
    }

    public function test_transaksi_masuk_menambah_saldo_dan_membuat_jurnal_terposting(): void
    {
        $transaksi = CashBankService::record(
            $this->kas,
            $this->akunPendapatan,
            CashBankTransaction::TYPE_IN,
            500000,
            today()->toDateString(),
            'Penerimaan lain-lain',
        );

        $this->assertSame(1500000.0, $this->kas->balance());
        $this->assertNotNull($transaksi->journal_entry_id);

        $jurnal = $transaksi->journalEntry;
        $this->assertSame(JournalEntry::STATUS_POSTED, $jurnal->status);
        $this->assertTrue($jurnal->isBalanced());
        $this->assertSame(500000.0, $jurnal->totalDebit());

        // Saldo buku besar akun kas harus sama dengan saldo modul kas.
        $this->assertSame(500000.0, $this->akunKas->balance());
    }

    public function test_transaksi_keluar_mengurangi_saldo_dan_mendebit_akun_lawan(): void
    {
        CashBankService::record(
            $this->kas,
            $this->akunBeban,
            CashBankTransaction::TYPE_OUT,
            300000,
            today()->toDateString(),
            'Bayar sewa',
        );

        $this->assertSame(700000.0, $this->kas->balance());
        $this->assertSame(-300000.0, $this->akunKas->balance());
        $this->assertSame(300000.0, $this->akunBeban->balance());
    }

    public function test_jumlah_nol_dan_jenis_tidak_valid_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CashBankService::record(
            $this->kas,
            $this->akunBeban,
            CashBankTransaction::TYPE_OUT,
            0,
            today()->toDateString(),
            'Nol',
        );
    }

    public function test_akun_lawan_induk_ditolak(): void
    {
        $induk = Account::create(['code' => '5000', 'name' => 'Beban', 'type' => Account::TYPE_EXPENSE]);
        Account::create(['code' => '5301', 'name' => 'Beban Sewa Anak', 'type' => Account::TYPE_EXPENSE, 'parent_id' => $induk->id]);

        $this->expectException(InvalidArgumentException::class);

        CashBankService::record(
            $this->kas,
            $induk,
            CashBankTransaction::TYPE_OUT,
            1000,
            today()->toDateString(),
            'Ke akun induk',
        );
    }

    public function test_izin_kas_bank_mengikuti_peran(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $manajer = User::factory()->create();
        $manajer->assignRole('Manajer');
        $this->assertTrue($manajer->can('lihat kas bank'));
        $this->assertTrue($manajer->can('buat kas bank'));
        $this->assertFalse($manajer->can('hapus kas bank'));

        $staf = User::factory()->create();
        $staf->assignRole('Staf');
        $this->assertTrue($staf->can('lihat kas bank'));
        $this->assertFalse($staf->can('buat kas bank'));

        $kasir = User::factory()->create();
        $kasir->assignRole('Kasir');
        $this->assertFalse($kasir->can('lihat kas bank'));
    }

    public function test_resource_kas_bank_mengikuti_izin_pengguna(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $manajer = User::factory()->create();
        $manajer->assignRole('Manajer');
        $this->actingAs($manajer);
        $this->assertTrue(CashBankAccountResource::canViewAny());
        $this->assertTrue(CashBankAccountResource::canCreate());
        $this->assertTrue(CashBankTransactionResource::canViewAny());

        $kasir = User::factory()->create();
        $kasir->assignRole('Kasir');
        $this->actingAs($kasir);
        $this->assertFalse(CashBankAccountResource::canViewAny());
        $this->assertFalse(CashBankTransactionResource::canViewAny());
    }

    public function test_transaksi_tercatat_tidak_bisa_diubah_atau_dihapus(): void
    {
        $transaksi = CashBankTransaction::factory()->create();

        $this->assertFalse(CashBankTransactionResource::canEdit($transaksi));
        $this->assertFalse(CashBankTransactionResource::canDelete($transaksi));
        $this->assertFalse(CashBankTransactionResource::canDeleteAny());
    }
}
