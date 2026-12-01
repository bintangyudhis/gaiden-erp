<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_seeder_membuat_lima_peran_dan_lima_puluh_sembilan_izin(): void
    {
        $this->assertSame(5, Role::count());
        $this->assertSame(59, Permission::count());
    }

    public function test_database_seeder_memberi_peran_super_admin_ke_admin(): void
    {
        // Urutan di DatabaseSeeder penting: pengguna admin harus sudah
        // ada sebelum RolePermissionSeeder memasangkan perannya, kalau
        // tidak admin masuk tanpa peran dan semua halaman menolaknya.
        $this->seed();

        $admin = User::where('email', 'admin@gaiden.local')->first();

        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('Super Admin'));
    }

    public function test_super_admin_lolos_semua_izin_lewat_gate_before(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->assertTrue($admin->can('hapus data master'));
        $this->assertTrue($admin->can('kelola peran'));
        $this->assertTrue($admin->can('kelola pengaturan'));
    }

    public function test_kasir_hanya_boleh_melihat_data_master(): void
    {
        $kasir = User::factory()->create();
        $kasir->assignRole('Kasir');

        $this->assertTrue($kasir->can('lihat data master'));
        $this->assertFalse($kasir->can('buat data master'));
        $this->assertFalse($kasir->can('hapus data master'));
        $this->assertFalse($kasir->can('kelola pengguna'));
    }

    public function test_staf_boleh_ubah_tapi_tidak_boleh_hapus(): void
    {
        $staf = User::factory()->create();
        $staf->assignRole('Staf');

        $this->assertTrue($staf->can('buat data master'));
        $this->assertTrue($staf->can('ubah data master'));
        $this->assertFalse($staf->can('hapus data master'));
    }

    public function test_manajer_boleh_menyetujui_cuti_dan_mengelola_penggajian(): void
    {
        $manajer = User::factory()->create();
        $manajer->assignRole('Manajer');

        $this->assertTrue($manajer->can('lihat hr'));
        $this->assertTrue($manajer->can('buat hr'));
        $this->assertTrue($manajer->can('ubah hr'));
        $this->assertFalse($manajer->can('hapus hr'));
        $this->assertTrue($manajer->can('setujui cuti'));
        $this->assertTrue($manajer->can('kelola penggajian'));
    }

    public function test_kasir_tidak_boleh_mengelola_hr(): void
    {
        $kasir = User::factory()->create();
        $kasir->assignRole('Kasir');

        $this->assertFalse($kasir->can('lihat hr'));
        $this->assertFalse($kasir->can('setujui cuti'));
        $this->assertFalse($kasir->can('kelola penggajian'));
    }

    public function test_admin_boleh_membuka_halaman_pengguna_peran_dan_pengaturan(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk();
        $this->actingAs($admin)
            ->get('/admin/roles')
            ->assertOk();
        $this->actingAs($admin)
            ->get('/admin/company-settings')
            ->assertOk();
        $this->actingAs($admin)
            ->get('/admin/activity-logs')
            ->assertOk();
    }

    public function test_kasir_ditolak_membuka_halaman_pengguna_dan_peran(): void
    {
        $kasir = User::factory()->create();
        $kasir->assignRole('Kasir');

        $this->actingAs($kasir)
            ->get('/admin/users')
            ->assertForbidden();
        $this->actingAs($kasir)
            ->get('/admin/roles')
            ->assertForbidden();
        $this->actingAs($kasir)
            ->get('/admin/company-settings')
            ->assertForbidden();
    }
}
