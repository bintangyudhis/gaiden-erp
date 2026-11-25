<?php

namespace Tests\Feature;

use App\Filament\Pages\NeracaPage;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinancialReportPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    protected function buatPengguna(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_halaman_laporan_terbuka_untuk_manajer(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->actingAs($manajer)->get('/admin/neraca')->assertOk()->assertSee('Neraca');
        $this->actingAs($manajer)->get('/admin/laba-rugi')->assertOk()->assertSee('Laba Rugi');
        $this->actingAs($manajer)->get('/admin/arus-kas')->assertOk()->assertSee('Arus Kas');
    }

    public function test_halaman_laporan_ditolak_untuk_pengguna_tanpa_izin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/neraca')->assertForbidden();
        $this->actingAs($user)->get('/admin/laba-rugi')->assertForbidden();
        $this->actingAs($user)->get('/admin/arus-kas')->assertForbidden();
    }

    public function test_halaman_neraca_menampilkan_total_setelah_jurnal_diposting(): void
    {
        $kas = Account::create(['code' => '1102', 'name' => 'Kas di Tangan', 'type' => Account::TYPE_ASSET]);
        $modal = Account::create(['code' => '3100', 'name' => 'Modal Pemilik', 'type' => Account::TYPE_EQUITY]);

        $jurnal = JournalEntry::create([
            'date' => today(),
            'description' => 'Setoran modal',
            'status' => JournalEntry::STATUS_DRAFT,
        ]);

        JournalEntryLine::create(['journal_entry_id' => $jurnal->id, 'account_id' => $kas->id, 'debit' => 2000000, 'credit' => 0]);
        JournalEntryLine::create(['journal_entry_id' => $jurnal->id, 'account_id' => $modal->id, 'debit' => 0, 'credit' => 2000000]);

        $jurnal->post();

        $manajer = $this->buatPengguna('Manajer');

        $this->actingAs($manajer)->get('/admin/neraca')
            ->assertOk()
            ->assertSee('Total Aset')
            ->assertSee('2.000.000')
            ->assertSee('Neraca seimbang');
    }

    public function test_filter_tanggal_neraca_mengubah_laporan(): void
    {
        $kas = Account::create(['code' => '1102', 'name' => 'Kas di Tangan', 'type' => Account::TYPE_ASSET]);
        $modal = Account::create(['code' => '3100', 'name' => 'Modal Pemilik', 'type' => Account::TYPE_EQUITY]);

        $jurnal = JournalEntry::create([
            'date' => today(),
            'description' => 'Setoran modal',
            'status' => JournalEntry::STATUS_DRAFT,
        ]);

        JournalEntryLine::create(['journal_entry_id' => $jurnal->id, 'account_id' => $kas->id, 'debit' => 2000000, 'credit' => 0]);
        JournalEntryLine::create(['journal_entry_id' => $jurnal->id, 'account_id' => $modal->id, 'debit' => 0, 'credit' => 2000000]);

        $jurnal->post();

        $manajer = $this->buatPengguna('Manajer');

        $this->actingAs($manajer);

        Livewire::test(NeracaPage::class)
            ->assertSee('2.000.000')
            ->set('data.per_tanggal', today()->copy()->subDay()->toDateString())
            ->assertDontSee('2.000.000')
            ->set('data.per_tanggal', today()->toDateString())
            ->assertSee('2.000.000');
    }

    public function test_halaman_laba_rugi_menampilkan_laba_bersih(): void
    {
        $kas = Account::create(['code' => '1102', 'name' => 'Kas di Tangan', 'type' => Account::TYPE_ASSET]);
        $pendapatan = Account::create(['code' => '4100', 'name' => 'Pendapatan Penjualan', 'type' => Account::TYPE_REVENUE]);

        $jurnal = JournalEntry::create([
            'date' => today(),
            'description' => 'Penjualan tunai',
            'status' => JournalEntry::STATUS_DRAFT,
        ]);

        JournalEntryLine::create(['journal_entry_id' => $jurnal->id, 'account_id' => $kas->id, 'debit' => 500000, 'credit' => 0]);
        JournalEntryLine::create(['journal_entry_id' => $jurnal->id, 'account_id' => $pendapatan->id, 'debit' => 0, 'credit' => 500000]);

        $jurnal->post();

        $manajer = $this->buatPengguna('Manajer');

        $this->actingAs($manajer)->get('/admin/laba-rugi')
            ->assertOk()
            ->assertSee('Laba Bersih')
            ->assertSee('500.000');
    }
}
