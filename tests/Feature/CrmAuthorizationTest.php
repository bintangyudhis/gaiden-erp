<?php

namespace Tests\Feature;

use App\Filament\Resources\LeadActivities\LeadActivityResource;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\LeadStages\LeadStageResource;
use App\Filament\Resources\LostReasons\LostReasonResource;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmAuthorizationTest extends TestCase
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

    public function test_manajer_boleh_mengelola_crm_dan_konversi_lead(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->assertTrue($manajer->can('lihat crm'));
        $this->assertTrue($manajer->can('buat crm'));
        $this->assertTrue($manajer->can('ubah crm'));
        $this->assertTrue($manajer->can('konversi lead'));
        $this->assertFalse($manajer->can('hapus crm'));
    }

    public function test_staf_hanya_boleh_melihat_crm(): void
    {
        $staf = $this->buatPengguna('Staf');

        $this->assertTrue($staf->can('lihat crm'));
        $this->assertFalse($staf->can('buat crm'));
        $this->assertFalse($staf->can('konversi lead'));
    }

    public function test_kasir_tidak_boleh_melihat_crm(): void
    {
        $kasir = $this->buatPengguna('Kasir');

        $this->assertFalse($kasir->can('lihat crm'));
        $this->assertFalse($kasir->can('konversi lead'));
    }

    public function test_resource_crm_mengikuti_izin_pengguna(): void
    {
        $staf = $this->buatPengguna('Staf');
        $this->actingAs($staf);

        $this->assertTrue(LeadResource::canViewAny());
        $this->assertFalse(LeadResource::canCreate());
        $this->assertTrue(LeadActivityResource::canViewAny());
        $this->assertFalse(LeadActivityResource::canCreate());
        $this->assertTrue(LeadStageResource::canViewAny());
        $this->assertTrue(LostReasonResource::canViewAny());
    }

    public function test_halaman_crm_ditolak_untuk_pengguna_tanpa_izin(): void
    {
        $kasir = $this->buatPengguna('Kasir');
        $this->actingAs($kasir);

        $this->get(LeadResource::getUrl('index'))->assertForbidden();
        $this->get(LeadActivityResource::getUrl('index'))->assertForbidden();
    }

    public function test_halaman_crm_terbuka_untuk_staf(): void
    {
        $staf = $this->buatPengguna('Staf');
        $this->actingAs($staf);

        $this->get(LeadResource::getUrl('index'))->assertOk();
        $this->get(LeadActivityResource::getUrl('index'))->assertOk();
    }
}
