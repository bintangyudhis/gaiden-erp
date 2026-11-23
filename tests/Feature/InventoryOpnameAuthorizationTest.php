<?php

namespace Tests\Feature;

use App\Filament\Resources\StockAlerts\StockAlertResource;
use App\Filament\Resources\StockOpnames\StockOpnameResource;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryOpnameAuthorizationTest extends TestCase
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

    public function test_manajer_boleh_mengelola_opname_stok(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->assertTrue($manajer->can('kelola opname stok'));
        $this->assertTrue($manajer->can('buat inventaris'));
    }

    public function test_staf_dan_kasir_tidak_boleh_mengelola_opname_stok(): void
    {
        $staf = $this->buatPengguna('Staf');
        $kasir = $this->buatPengguna('Kasir');

        $this->assertFalse($staf->can('kelola opname stok'));
        $this->assertFalse($kasir->can('kelola opname stok'));
        $this->assertTrue($staf->can('lihat inventaris'));
        $this->assertTrue($kasir->can('lihat inventaris'));
    }

    public function test_resource_opname_mengikuti_izin_pengguna(): void
    {
        $staf = $this->buatPengguna('Staf');
        $this->actingAs($staf);

        $this->assertTrue(StockOpnameResource::canViewAny());
        $this->assertFalse(StockOpnameResource::canCreate());
        $this->assertTrue(StockAlertResource::canViewAny());
        $this->assertFalse(StockAlertResource::canCreate());
    }

    public function test_halaman_opname_dan_peringatan_ditolak_untuk_pengguna_tanpa_izin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/stock-opnames')->assertForbidden();
        $this->actingAs($user)->get('/admin/stock-alerts')->assertForbidden();
    }

    public function test_halaman_opname_dan_peringatan_terbuka_untuk_manajer(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->actingAs($manajer)->get('/admin/stock-opnames')->assertOk();
        $this->actingAs($manajer)->get('/admin/stock-alerts')->assertOk();
    }
}
