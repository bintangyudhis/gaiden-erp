<?php

namespace Tests\Feature;

use App\Filament\Resources\Stocks\StockResource;
use App\Filament\Resources\StockTransfers\StockTransferResource;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryAuthorizationTest extends TestCase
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

    public function test_manajer_boleh_lihat_buat_ubah_dan_kelola_transfer_stok(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->assertTrue($manajer->can('lihat inventaris'));
        $this->assertTrue($manajer->can('buat inventaris'));
        $this->assertTrue($manajer->can('ubah inventaris'));
        $this->assertTrue($manajer->can('kelola transfer stok'));
        $this->assertFalse($manajer->can('hapus inventaris'));
    }

    public function test_staf_hanya_boleh_melihat_inventaris(): void
    {
        $staf = $this->buatPengguna('Staf');

        $this->assertTrue($staf->can('lihat inventaris'));
        $this->assertFalse($staf->can('buat inventaris'));
        $this->assertFalse($staf->can('kelola transfer stok'));
    }

    public function test_kasir_boleh_melihat_inventaris(): void
    {
        $kasir = $this->buatPengguna('Kasir');

        $this->assertTrue($kasir->can('lihat inventaris'));
        $this->assertFalse($kasir->can('buat inventaris'));
    }

    public function test_resource_stok_mengikuti_izin_pengguna(): void
    {
        $staf = $this->buatPengguna('Staf');
        $this->actingAs($staf);

        $this->assertTrue(StockResource::canViewAny());
        $this->assertFalse(StockResource::canCreate());
    }

    public function test_halaman_inventaris_ditolak_untuk_pengguna_tanpa_izin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/stocks')->assertForbidden();
        $this->actingAs($user)->get('/admin/stock-movements')->assertForbidden();
        $this->actingAs($user)->get('/admin/stock-transfers')->assertForbidden();
    }

    public function test_halaman_transfer_terbuka_untuk_manajer(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->actingAs($manajer)->get('/admin/stock-transfers')->assertOk();
    }

    public function test_resource_transfer_mengikuti_izin_pengguna(): void
    {
        $kasir = $this->buatPengguna('Kasir');
        $this->actingAs($kasir);

        $this->assertTrue(StockTransferResource::canViewAny());
        $this->assertFalse(StockTransferResource::canCreate());
    }
}
