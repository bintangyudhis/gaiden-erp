<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadStage;
use App\Models\LostReason;
use App\Models\User;
use Database\Seeders\CrmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CrmApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $pengguna;

    protected LeadStage $baru;

    protected LeadStage $kalah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CrmSeeder::class);

        $this->pengguna = User::factory()->create();
        $this->baru = LeadStage::where('name', 'Baru')->firstOrFail();
        $this->kalah = LeadStage::where('name', 'Kalah')->firstOrFail();
    }

    protected function sebagaiPengguna(): void
    {
        Sanctum::actingAs($this->pengguna);
    }

    public function test_tamu_ditolak_membuka_api_crm(): void
    {
        $this->getJson('/api/v1/crm/leads')->assertUnauthorized();
    }

    public function test_daftar_tahap_beserta_jumlah_lead(): void
    {
        $this->sebagaiPengguna();

        $response = $this->getJson('/api/v1/crm/tahap');

        $response->assertOk();
        $this->assertCount(6, $response->json());
        $this->assertSame('Baru', $response->json()[0]['name']);
    }

    public function test_daftar_lead_bisa_disaring_per_tahap_dan_dicari(): void
    {
        $this->sebagaiPengguna();

        $this->getJson('/api/v1/crm/leads?lead_stage_id='.$this->baru->id)
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/crm/leads?search=Siti')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_detail_lead_memuat_aktivitas_dan_kontak(): void
    {
        $this->sebagaiPengguna();

        $lead = Lead::whereNotNull('contact_id')->firstOrFail();

        $this->getJson('/api/v1/crm/leads/'.$lead->id)
            ->assertOk()
            ->assertJsonPath('contact.code', 'PLG-0001')
            ->assertJsonPath('stage.name', 'Menang');
    }

    public function test_buat_lead_memakai_tahap_bawaan_bila_tidak_diisi(): void
    {
        $this->sebagaiPengguna();

        $response = $this->postJson('/api/v1/crm/leads', [
            'name' => 'Lead Baru API',
            'email' => 'baru@api.example.com',
            'source' => Lead::SOURCE_WEBSITE,
            'estimated_value' => 3000000,
            'probability' => 10,
        ]);

        $response->assertCreated();
        $this->assertSame($this->baru->id, $response->json('lead_stage_id'));
        $this->assertDatabaseHas('leads', ['email' => 'baru@api.example.com']);
    }

    public function test_buat_lead_tanpa_nama_ditolak(): void
    {
        $this->sebagaiPengguna();

        $this->postJson('/api/v1/crm/leads', ['email' => 'tanpanama@api.example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_ubah_lead_dan_pindah_tahap(): void
    {
        $this->sebagaiPengguna();

        $lead = Lead::where('lead_stage_id', $this->baru->id)->firstOrFail();

        $this->putJson('/api/v1/crm/leads/'.$lead->id, [
            'probability' => 40,
            'lead_stage_id' => LeadStage::where('name', 'Dihubungi')->firstOrFail()->id,
        ])->assertOk();

        $this->assertSame(40, $lead->fresh()->probability);
        $this->assertSame('Dihubungi', $lead->fresh()->stage->name);
    }

    public function test_pindah_ke_tahap_kalah_lewat_api_tanpa_alasan_ditolak(): void
    {
        $this->sebagaiPengguna();

        $lead = Lead::where('lead_stage_id', $this->baru->id)->firstOrFail();

        $this->putJson('/api/v1/crm/leads/'.$lead->id, [
            'lead_stage_id' => $this->kalah->id,
        ])->assertUnprocessable();
    }

    public function test_tambah_dan_tandai_selesai_aktivitas(): void
    {
        $this->sebagaiPengguna();

        $lead = Lead::where('lead_stage_id', $this->baru->id)->firstOrFail();

        $response = $this->postJson('/api/v1/crm/leads/'.$lead->id.'/aktivitas', [
            'type' => LeadActivity::TYPE_WHATSAPP,
            'subject' => 'Kirim katalog lewat WhatsApp',
            'due_date' => today()->addDay()->toDateString(),
        ]);

        $response->assertCreated();

        $activity = LeadActivity::findOrFail($response->json('id'));

        $this->postJson('/api/v1/crm/aktivitas/'.$activity->id.'/selesai')
            ->assertOk()
            ->assertJsonPath('completed_at', fn ($value) => $value !== null);

        $this->assertNotNull($activity->fresh()->completed_at);
    }

    public function test_konversi_lead_lewat_api(): void
    {
        $this->sebagaiPengguna();

        $lead = Lead::where('lead_stage_id', $this->baru->id)->firstOrFail();

        $response = $this->postJson('/api/v1/crm/leads/'.$lead->id.'/konversi');

        $response->assertOk();
        $this->assertSame('PLG-0002', $response->json('contact.code'));
        $this->assertTrue($lead->fresh()->isConverted());
    }

    public function test_konversi_lead_kalah_lewat_api_ditolak(): void
    {
        $this->sebagaiPengguna();

        $lead = Lead::where('lead_stage_id', $this->kalah->id)->firstOrFail();

        $this->postJson('/api/v1/crm/leads/'.$lead->id.'/konversi')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Lead yang kalah tidak bisa dikonversi menjadi pelanggan.');
    }
}
