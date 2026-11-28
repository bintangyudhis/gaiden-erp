<?php

namespace Tests\Feature;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function buatPengguna(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_kasir_tidak_boleh_membuka_halaman_leads(): void
    {
        $kasir = $this->buatPengguna('Kasir');

        $this->actingAs($kasir)->get('/admin/leads')->assertForbidden();
    }

    public function test_staf_boleh_melihat_tapi_tidak_boleh_membuat_lead(): void
    {
        $staf = $this->buatPengguna('Staf');

        $this->actingAs($staf)->get('/admin/leads')->assertOk();
        $this->actingAs($staf)->get('/admin/leads/create')->assertForbidden();
    }

    public function test_kasir_boleh_melihat_produk(): void
    {
        $kasir = $this->buatPengguna('Kasir');

        $this->actingAs($kasir)->get('/admin/products')->assertOk();
    }

    public function test_tamu_diarahkan_ke_login_panel(): void
    {
        $this->get('/admin/leads')->assertRedirectContains('login');
    }

    public function test_api_tanpa_token_menolak(): void
    {
        $this->getJson('/api/v1/produk')->assertUnauthorized();
    }

    public function test_staf_tidak_boleh_hapus_massal_lead(): void
    {
        $staf = $this->buatPengguna('Staf');
        $this->actingAs($staf);

        $this->assertFalse(LeadResource::canDeleteAny());
    }

    public function test_staf_boleh_melihat_satu_lead(): void
    {
        $staf = $this->buatPengguna('Staf');
        $this->actingAs($staf);

        $this->assertTrue(LeadResource::canView(new Lead));
    }

    public function test_kasir_tidak_boleh_melihat_satu_lead(): void
    {
        $kasir = $this->buatPengguna('Kasir');
        $this->actingAs($kasir);

        $this->assertFalse(LeadResource::canView(new Lead));
    }

    public function test_manajer_tidak_boleh_hapus_massal_lead(): void
    {
        $manajer = $this->buatPengguna('Manajer');
        $this->actingAs($manajer);

        $this->assertFalse(LeadResource::canDeleteAny());
    }

    public function test_pengguna_tanpa_peran_tidak_boleh_membuka_peringatan_stok(): void
    {
        $pengguna = User::factory()->create();

        $this->actingAs($pengguna)->get('/admin/stock-alerts')->assertForbidden();
    }

    public function test_staf_boleh_membuka_peringatan_stok(): void
    {
        $staf = $this->buatPengguna('Staf');

        $this->actingAs($staf)->get('/admin/stock-alerts')->assertOk();
    }
}
