<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinancialReportApiTest extends TestCase
{
    use RefreshDatabase;

    protected Account $kas;

    protected Account $modal;

    protected Account $pendapatan;

    protected User $pengguna;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kas = Account::create(['code' => '1102', 'name' => 'Kas di Tangan', 'type' => Account::TYPE_ASSET]);
        $this->modal = Account::create(['code' => '3100', 'name' => 'Modal Pemilik', 'type' => Account::TYPE_EQUITY]);
        $this->pendapatan = Account::create(['code' => '4100', 'name' => 'Pendapatan Penjualan', 'type' => Account::TYPE_REVENUE]);
        $this->pengguna = User::factory()->create();
    }

    protected function sebagaiPengguna(): void
    {
        Sanctum::actingAs($this->pengguna, ['*']);
    }

    protected function buatJurnalDiposting(array $baris): JournalEntry
    {
        $jurnal = JournalEntry::create([
            'date' => today(),
            'description' => 'Jurnal uji API laporan',
            'status' => JournalEntry::STATUS_DRAFT,
        ]);

        foreach ($baris as $barisData) {
            JournalEntryLine::create(array_merge(['journal_entry_id' => $jurnal->id], $barisData));
        }

        $jurnal->post($this->pengguna);

        return $jurnal->fresh();
    }

    public function test_tanpa_token_api_laporan_ditolak(): void
    {
        $this->getJson('/api/v1/akuntansi/laporan/neraca')->assertUnauthorized();
        $this->getJson('/api/v1/akuntansi/laporan/laba-rugi')->assertUnauthorized();
        $this->getJson('/api/v1/akuntansi/laporan/arus-kas')->assertUnauthorized();
    }

    public function test_api_neraca_menampilkan_total_seimbang(): void
    {
        $this->sebagaiPengguna();

        $this->buatJurnalDiposting([
            ['account_id' => $this->kas->id, 'debit' => 2000000, 'credit' => 0],
            ['account_id' => $this->modal->id, 'debit' => 0, 'credit' => 2000000],
        ]);

        $this->getJson('/api/v1/akuntansi/laporan/neraca')
            ->assertOk()
            ->assertJsonPath('total_aset', 2000000)
            ->assertJsonPath('total_kewajiban_ekuitas', 2000000)
            ->assertJsonPath('seimbang', true);
    }

    public function test_api_laba_rugi_dan_arus_kas_menampilkan_total(): void
    {
        $this->sebagaiPengguna();

        $this->buatJurnalDiposting([
            ['account_id' => $this->kas->id, 'debit' => 2000000, 'credit' => 0],
            ['account_id' => $this->modal->id, 'debit' => 0, 'credit' => 2000000],
        ]);

        $this->buatJurnalDiposting([
            ['account_id' => $this->kas->id, 'debit' => 500000, 'credit' => 0],
            ['account_id' => $this->pendapatan->id, 'debit' => 0, 'credit' => 500000],
        ]);

        $this->getJson('/api/v1/akuntansi/laporan/laba-rugi')
            ->assertOk()
            ->assertJsonPath('total_pendapatan', 500000)
            ->assertJsonPath('laba_bersih', 500000);

        $this->getJson('/api/v1/akuntansi/laporan/arus-kas')
            ->assertOk()
            ->assertJsonPath('total_operasi', 500000)
            ->assertJsonPath('total_pendanaan', 2000000)
            ->assertJsonPath('saldo_akhir', 2500000)
            ->assertJsonPath('cocok', true);
    }
}
