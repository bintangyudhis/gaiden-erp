<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountingApiTest extends TestCase
{
    use RefreshDatabase;

    protected Account $kas;

    protected Account $modal;

    protected User $pengguna;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kas = Account::create(['code' => '1101', 'name' => 'Kas Kecil', 'type' => Account::TYPE_ASSET]);
        $this->modal = Account::create(['code' => '3100', 'name' => 'Modal Pemilik', 'type' => Account::TYPE_EQUITY]);
        $this->pengguna = User::factory()->create();
    }

    protected function sebagaiPengguna(): void
    {
        Sanctum::actingAs($this->pengguna, ['*']);
    }

    protected function buatJurnalDiposting(): JournalEntry
    {
        $jurnal = JournalEntry::create([
            'date' => today(),
            'description' => 'Setoran modal',
            'status' => JournalEntry::STATUS_DRAFT,
        ]);

        JournalEntryLine::create(['journal_entry_id' => $jurnal->id, 'account_id' => $this->kas->id, 'debit' => 2000000, 'credit' => 0]);
        JournalEntryLine::create(['journal_entry_id' => $jurnal->id, 'account_id' => $this->modal->id, 'debit' => 0, 'credit' => 2000000]);

        $jurnal->post($this->pengguna);

        return $jurnal->fresh();
    }

    public function test_tanpa_token_api_akuntansi_ditolak(): void
    {
        $this->getJson('/api/v1/akuntansi/akun')->assertUnauthorized();
        $this->getJson('/api/v1/akuntansi/jurnal')->assertUnauthorized();
        $this->getJson('/api/v1/akuntansi/neraca-saldo')->assertUnauthorized();
    }

    public function test_daftar_akun_bisa_difilter_jenis(): void
    {
        $this->sebagaiPengguna();

        $this->getJson('/api/v1/akuntansi/akun?type=aset')
            ->assertOk()
            ->assertJsonPath('data.0.code', '1101')
            ->assertJsonPath('total', 1);

        $this->getJson('/api/v1/akuntansi/akun?type=ekuitas')
            ->assertOk()
            ->assertJsonPath('data.0.code', '3100');
    }

    public function test_detail_akun_membawa_saldo(): void
    {
        $this->sebagaiPengguna();

        $this->buatJurnalDiposting();

        $this->getJson('/api/v1/akuntansi/akun/'.$this->kas->id)
            ->assertOk()
            ->assertJsonPath('code', '1101')
            ->assertJsonPath('balance', 2000000);
    }

    public function test_daftar_jurnal_bisa_difilter_status(): void
    {
        $this->sebagaiPengguna();

        $jurnal = $this->buatJurnalDiposting();

        $this->getJson('/api/v1/akuntansi/jurnal?status=diposting')
            ->assertOk()
            ->assertJsonPath('data.0.number', $jurnal->number);

        $this->getJson('/api/v1/akuntansi/jurnal?status=draft')
            ->assertOk()
            ->assertJsonPath('total', 0);
    }

    public function test_detail_jurnal_membawa_baris_dan_akunnya(): void
    {
        $this->sebagaiPengguna();

        $jurnal = $this->buatJurnalDiposting();

        $this->getJson('/api/v1/akuntansi/jurnal/'.$jurnal->id)
            ->assertOk()
            ->assertJsonPath('number', $jurnal->number)
            ->assertJsonCount(2, 'lines')
            ->assertJsonPath('lines.0.account.code', '1101');
    }

    public function test_buku_besar_menampilkan_saldo_akhir(): void
    {
        $this->sebagaiPengguna();

        $this->buatJurnalDiposting();

        $this->getJson('/api/v1/akuntansi/buku-besar/'.$this->kas->id)
            ->assertOk()
            ->assertJsonPath('account.code', '1101')
            ->assertJsonPath('opening_balance', 0)
            ->assertJsonPath('closing_balance', 2000000)
            ->assertJsonCount(1, 'entries');
    }

    public function test_neraca_saldo_seimbang(): void
    {
        $this->sebagaiPengguna();

        $this->buatJurnalDiposting();

        $this->getJson('/api/v1/akuntansi/neraca-saldo')
            ->assertOk()
            ->assertJsonPath('totals.debit', 2000000)
            ->assertJsonPath('totals.credit', 2000000)
            ->assertJsonPath('totals.balanced', true);
    }
}
