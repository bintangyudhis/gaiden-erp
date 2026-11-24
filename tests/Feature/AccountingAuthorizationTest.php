<?php

namespace Tests\Feature;

use App\Filament\Resources\Accounts\AccountResource;
use App\Filament\Resources\JournalEntries\JournalEntryResource;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingAuthorizationTest extends TestCase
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

    public function test_manajer_boleh_mengelola_akuntansi_dan_posting_jurnal(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->assertTrue($manajer->can('lihat akuntansi'));
        $this->assertTrue($manajer->can('buat akuntansi'));
        $this->assertTrue($manajer->can('ubah akuntansi'));
        $this->assertTrue($manajer->can('posting jurnal'));
        $this->assertFalse($manajer->can('hapus akuntansi'));
    }

    public function test_staf_hanya_boleh_melihat_akuntansi(): void
    {
        $staf = $this->buatPengguna('Staf');

        $this->assertTrue($staf->can('lihat akuntansi'));
        $this->assertFalse($staf->can('buat akuntansi'));
        $this->assertFalse($staf->can('posting jurnal'));
    }

    public function test_kasir_tidak_boleh_melihat_akuntansi(): void
    {
        $kasir = $this->buatPengguna('Kasir');

        $this->assertFalse($kasir->can('lihat akuntansi'));
        $this->assertFalse($kasir->can('posting jurnal'));
    }

    public function test_resource_akuntansi_mengikuti_izin_pengguna(): void
    {
        $staf = $this->buatPengguna('Staf');
        $this->actingAs($staf);

        $this->assertTrue(AccountResource::canViewAny());
        $this->assertFalse(AccountResource::canCreate());
        $this->assertTrue(JournalEntryResource::canViewAny());
        $this->assertFalse(JournalEntryResource::canCreate());
    }

    public function test_halaman_akuntansi_ditolak_untuk_pengguna_tanpa_izin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/accounts')->assertForbidden();
        $this->actingAs($user)->get('/admin/journal-entries')->assertForbidden();
    }

    public function test_halaman_akuntansi_terbuka_untuk_manajer(): void
    {
        $manajer = $this->buatPengguna('Manajer');

        $this->actingAs($manajer)->get('/admin/accounts')->assertOk();
        $this->actingAs($manajer)->get('/admin/journal-entries')->assertOk();
    }
}
