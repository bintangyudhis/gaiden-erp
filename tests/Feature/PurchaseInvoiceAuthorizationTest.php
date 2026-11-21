<?php

namespace Tests\Feature;

use App\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource;
use App\Filament\Resources\PurchaseReturns\PurchaseReturnResource;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseInvoiceAuthorizationTest extends TestCase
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

    public function test_manajer_boleh_kelola_invoice_dan_retur_pembelian(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->assertTrue($manajer->can('kelola invoice pembelian'));
        $this->assertTrue($manajer->can('kelola retur pembelian'));
        $this->assertTrue($manajer->can('lihat pembelian'));
    }

    public function test_staf_tidak_boleh_kelola_invoice_dan_retur_pembelian(): void
    {
        $staf = $this->buatPengguna('Staf');

        $this->assertTrue($staf->can('lihat pembelian'));
        $this->assertFalse($staf->can('kelola invoice pembelian'));
        $this->assertFalse($staf->can('kelola retur pembelian'));
    }

    public function test_kasir_tidak_boleh_kelola_invoice_dan_retur_pembelian(): void
    {
        $kasir = $this->buatPengguna('Kasir');

        $this->assertFalse($kasir->can('lihat pembelian'));
        $this->assertFalse($kasir->can('kelola invoice pembelian'));
        $this->assertFalse($kasir->can('kelola retur pembelian'));
    }

    public function test_resource_invoice_pembelian_mengikuti_izin_pengguna(): void
    {
        $staf = $this->buatPengguna('Staf');
        $this->actingAs($staf);

        $this->assertTrue(PurchaseInvoiceResource::canViewAny());
        $this->assertTrue(PurchaseReturnResource::canViewAny());
        $this->assertFalse(PurchaseInvoiceResource::canCreate());
    }

    public function test_halaman_invoice_dan_retur_pembelian_ditolak_untuk_pengguna_tanpa_izin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/purchase-invoices')->assertForbidden();
        $this->actingAs($user)->get('/admin/purchase-returns')->assertForbidden();
    }

    public function test_halaman_invoice_pembelian_terbuka_untuk_manajer(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->actingAs($manajer)->get('/admin/purchase-invoices')->assertOk();
        $this->actingAs($manajer)->get('/admin/purchase-returns')->assertOk();
    }
}
