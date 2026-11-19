<?php

namespace Tests\Feature;

use App\Filament\Resources\Quotations\QuotationResource;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesAuthorizationTest extends TestCase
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

    public function test_manajer_boleh_lihat_buat_ubah_dan_setujui_penawaran(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->assertTrue($manajer->can('lihat penjualan'));
        $this->assertTrue($manajer->can('buat penjualan'));
        $this->assertTrue($manajer->can('ubah penjualan'));
        $this->assertTrue($manajer->can('setujui penawaran'));
        $this->assertTrue($manajer->can('kelola invoice'));
        $this->assertFalse($manajer->can('hapus penjualan'));
    }

    public function test_staf_hanya_boleh_melihat_penjualan(): void
    {
        $staf = $this->buatPengguna('Staf');

        $this->assertTrue($staf->can('lihat penjualan'));
        $this->assertFalse($staf->can('buat penjualan'));
        $this->assertFalse($staf->can('setujui penawaran'));
        $this->assertFalse($staf->can('kelola invoice'));
    }

    public function test_kasir_boleh_melihat_dan_membuat_penjualan(): void
    {
        $kasir = $this->buatPengguna('Kasir');

        $this->assertTrue($kasir->can('lihat penjualan'));
        $this->assertTrue($kasir->can('buat penjualan'));
        $this->assertFalse($kasir->can('ubah penjualan'));
        $this->assertFalse($kasir->can('setujui penawaran'));
    }

    public function test_resource_penawaran_mengikuti_izin_pengguna(): void
    {
        $staf = $this->buatPengguna('Staf');
        $this->actingAs($staf);

        $this->assertTrue(QuotationResource::canViewAny());
        $this->assertFalse(QuotationResource::canCreate());
    }

    public function test_halaman_penawaran_ditolak_untuk_pengguna_tanpa_izin_penjualan(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/quotations')->assertForbidden();
        $this->actingAs($user)->get('/admin/sales-invoices')->assertForbidden();
    }

    public function test_halaman_penawaran_terbuka_untuk_kasir(): void
    {
        $kasir = $this->buatPengguna('Kasir');

        $this->actingAs($kasir)->get('/admin/quotations')->assertOk();
    }
}
