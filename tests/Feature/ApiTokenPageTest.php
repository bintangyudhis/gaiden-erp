<?php

namespace Tests\Feature;

use App\Filament\Resources\ApiTokens\ApiTokenResource;
use App\Filament\Resources\ApiTokens\Pages\CreateApiToken;
use App\Filament\Resources\ApiTokens\Pages\ListApiTokens;
use App\Models\User;
use App\Support\ApiTokenAbilities;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ApiTokenPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_daftar_token_tampil_untuk_admin(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->get(ApiTokenResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Token API');
    }

    public function test_daftar_token_ditolak_tanpa_izin(): void
    {
        $staf = User::factory()->create();
        $staf->assignRole('Staf');

        $this->actingAs($staf)
            ->get(ApiTokenResource::getUrl('index'))
            ->assertForbidden();
    }

    public function test_buat_token_lewat_halaman_menyimpan_token_terhash(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin);

        Livewire::test(CreateApiToken::class)
            ->fillForm([
                'pengguna_id' => $admin->id,
                'name' => 'Toko Online',
                'abilities' => [ApiTokenAbilities::BACA_PRODUK],
            ])
            ->call('create')
            ->assertHasNoErrors()
            ->assertNotified();

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $admin->id,
            'name' => 'Toko Online',
        ]);
    }

    public function test_cabut_token_lewat_tabel_menghapus_token(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $baru = $admin->createToken('POS Mitra', [ApiTokenAbilities::BACA_PENJUALAN]);

        $this->actingAs($admin);

        Livewire::test(ListApiTokens::class)
            ->callTableAction('delete', $baru->accessToken)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $baru->accessToken->id,
        ]);
    }
}
