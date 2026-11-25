<?php

namespace Tests\Feature;

use App\Filament\Pages\CompanySettings;
use App\Models\CompanySetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanySettingsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_halaman_pengaturan_menampilkan_formulir(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)->get('/admin/company-settings')
            ->assertOk()
            ->assertSee('Nama Perusahaan')
            ->assertSee('Simpan Pengaturan');
    }

    public function test_halaman_pengaturan_ditolak_tanpa_izin(): void
    {
        $staf = User::factory()->create();
        $staf->assignRole('Staf');

        $this->actingAs($staf)->get('/admin/company-settings')->assertForbidden();
    }

    public function test_menyimpan_pengaturan_lewat_halaman(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin);

        Livewire::test(CompanySettings::class)
            ->set('data.nama_perusahaan', 'PT Maju Bersama')
            ->set('data.tarif_ppn', 11)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('PT Maju Bersama', CompanySetting::get('nama_perusahaan'));
    }
}
