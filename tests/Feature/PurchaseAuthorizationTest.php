<?php

namespace Tests\Feature;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseAuthorizationTest extends TestCase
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

    public function test_manajer_boleh_lihat_buat_ubah_dan_setujui_purchase_order(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->assertTrue($manajer->can('lihat pembelian'));
        $this->assertTrue($manajer->can('buat pembelian'));
        $this->assertTrue($manajer->can('ubah pembelian'));
        $this->assertTrue($manajer->can('setujui purchase order'));
        $this->assertTrue($manajer->can('kelola penerimaan barang'));
        $this->assertFalse($manajer->can('hapus pembelian'));
    }

    public function test_staf_hanya_boleh_melihat_pembelian(): void
    {
        $staf = $this->buatPengguna('Staf');

        $this->assertTrue($staf->can('lihat pembelian'));
        $this->assertFalse($staf->can('buat pembelian'));
        $this->assertFalse($staf->can('setujui purchase order'));
        $this->assertFalse($staf->can('kelola penerimaan barang'));
    }

    public function test_kasir_tidak_boleh_melihat_pembelian(): void
    {
        $kasir = $this->buatPengguna('Kasir');

        $this->assertFalse($kasir->can('lihat pembelian'));
        $this->assertFalse($kasir->can('buat pembelian'));
        $this->assertFalse($kasir->can('setujui purchase order'));
    }

    public function test_resource_purchase_order_mengikuti_izin_pengguna(): void
    {
        $staf = $this->buatPengguna('Staf');
        $this->actingAs($staf);

        $this->assertTrue(PurchaseOrderResource::canViewAny());
        $this->assertFalse(PurchaseOrderResource::canCreate());
    }

    public function test_halaman_purchase_order_ditolak_untuk_pengguna_tanpa_izin_pembelian(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/purchase-orders')->assertForbidden();
        $this->actingAs($user)->get('/admin/goods-receipts')->assertForbidden();
    }

    public function test_halaman_purchase_order_terbuka_untuk_manajer(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->actingAs($manajer)->get('/admin/purchase-orders')->assertOk();
    }
}
