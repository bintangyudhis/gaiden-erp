<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadStage;
use App\Models\LostReason;
use App\Models\User;
use App\Services\LeadService;
use Database\Seeders\CrmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class CrmTest extends TestCase
{
    use RefreshDatabase;

    protected LeadStage $baru;

    protected LeadStage $menang;

    protected LeadStage $kalah;

    protected User $pengguna;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CrmSeeder::class);

        $this->baru = LeadStage::where('name', 'Baru')->firstOrFail();
        $this->menang = LeadStage::where('name', 'Menang')->firstOrFail();
        $this->kalah = LeadStage::where('name', 'Kalah')->firstOrFail();
        $this->pengguna = User::factory()->create();
    }

    protected function buatLead(array $data = []): Lead
    {
        return Lead::create(array_merge([
            'name' => 'Calon Pelanggan',
            'company' => 'CV Uji',
            'email' => 'calon@uji.example.com',
            'lead_stage_id' => $this->baru->id,
        ], $data));
    }

    public function test_seeder_membuat_enam_tahap_lima_alasan_dan_lima_lead(): void
    {
        $this->assertSame(6, LeadStage::count());
        $this->assertSame(5, LostReason::count());
        $this->assertSame(5, Lead::count());
        $this->assertSame(1, Lead::whereNotNull('contact_id')->count());
        $this->assertSame(1, Lead::where('lead_stage_id', $this->kalah->id)->count());
    }

    public function test_lead_baru_aktif_bukan_menang_bukan_kalah(): void
    {
        $lead = $this->buatLead();

        $this->assertTrue($lead->isActive());
        $this->assertFalse($lead->isWon());
        $this->assertFalse($lead->isLost());
        $this->assertFalse($lead->isConverted());
    }

    public function test_lead_di_tahap_menang_terdeteksi_menang(): void
    {
        $lead = $this->buatLead(['lead_stage_id' => $this->menang->id]);

        $this->assertTrue($lead->isWon());
        $this->assertFalse($lead->isActive());
    }

    public function test_konversi_membuat_kontak_pelanggan_dan_pindah_ke_tahap_menang(): void
    {
        $lead = $this->buatLead(['estimated_value' => 10000000]);

        $contact = app(LeadService::class)->convert($lead, $this->pengguna->id);

        $this->assertSame(Contact::TYPE_CUSTOMER, $contact->type);
        $this->assertSame('PLG-0002', $contact->code);
        $this->assertSame('Calon Pelanggan', $contact->name);
        $this->assertTrue($lead->fresh()->isConverted());
        $this->assertTrue($lead->fresh()->isWon());
        $this->assertSame(1, $lead->activities()->where('subject', 'like', 'Lead dikonversi%')->count());
    }

    public function test_konversi_kedua_kali_ditolak(): void
    {
        $lead = $this->buatLead();

        app(LeadService::class)->convert($lead, $this->pengguna->id);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('sudah dikonversi');

        app(LeadService::class)->convert($lead, $this->pengguna->id);
    }

    public function test_konversi_lead_kalah_ditolak(): void
    {
        $alasan = LostReason::first();
        $lead = $this->buatLead([
            'lead_stage_id' => $this->kalah->id,
            'lost_reason_id' => $alasan->id,
        ]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('tidak bisa dikonversi');

        app(LeadService::class)->convert($lead, $this->pengguna->id);
    }

    public function test_pindah_ke_tahap_kalah_tanpa_alasan_ditolak(): void
    {
        $lead = $this->buatLead();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('alasan kalah');

        app(LeadService::class)->moveToStage($lead, $this->kalah);
    }

    public function test_pindah_ke_tahap_kalah_dengan_alasan_mencatat_aktivitas(): void
    {
        $alasan = LostReason::first();
        $lead = $this->buatLead();

        $hasil = app(LeadService::class)->moveToStage($lead, $this->kalah, $alasan->id, $this->pengguna->id);

        $this->assertTrue($hasil->isLost());
        $this->assertSame($alasan->id, $hasil->lost_reason_id);
        $this->assertSame(1, $lead->activities()->where('subject', 'like', 'Tahap lead berubah%')->count());
    }

    public function test_lead_yang_sudah_dikonversi_tidak_bisa_kembali_ke_tahap_aktif(): void
    {
        $lead = $this->buatLead();

        app(LeadService::class)->convert($lead, $this->pengguna->id);

        $this->expectException(LogicException::class);

        app(LeadService::class)->moveToStage($lead, $this->baru);
    }

    public function test_aktivitas_lewat_tenggat_terdeteksi(): void
    {
        $lead = $this->buatLead();

        $terlambat = LeadActivity::create([
            'lead_id' => $lead->id,
            'type' => LeadActivity::TYPE_CALL,
            'subject' => 'Telepon susulan',
            'due_date' => today()->subDay(),
        ]);

        $selesai = LeadActivity::create([
            'lead_id' => $lead->id,
            'type' => LeadActivity::TYPE_EMAIL,
            'subject' => 'Kirim penawaran',
            'due_date' => today()->subDay(),
            'completed_at' => now()->subDay(),
        ]);

        $this->assertTrue($terlambat->isOverdue());
        $this->assertFalse($selesai->isOverdue());
        $this->assertTrue(Lead::overdue()->where('id', $lead->id)->exists());
    }

    public function test_tandai_aktivitas_selesai(): void
    {
        $lead = $this->buatLead();

        $aktivitas = LeadActivity::create([
            'lead_id' => $lead->id,
            'type' => LeadActivity::TYPE_MEETING,
            'subject' => 'Presentasi produk',
            'due_date' => today(),
        ]);

        $this->assertFalse($aktivitas->isCompleted());

        $aktivitas->complete();

        $this->assertTrue($aktivitas->fresh()->isCompleted());
    }
}
