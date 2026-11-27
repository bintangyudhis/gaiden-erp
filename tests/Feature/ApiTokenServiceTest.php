<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ApiTokenService;
use App\Support\ApiTokenAbilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class ApiTokenServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_buat_token_menyimpan_token_terhash_dan_mengembalikan_teks_asli(): void
    {
        $user = User::factory()->create();
        $service = app(ApiTokenService::class);

        $baru = $service->create($user, 'Toko Online', [ApiTokenAbilities::BACA_PRODUK]);

        $this->assertNotEmpty($baru->plainTextToken);
        $this->assertSame('Toko Online', $baru->accessToken->name);
        $this->assertSame([ApiTokenAbilities::BACA_PRODUK], $baru->accessToken->abilities);
        $this->assertNotSame($baru->plainTextToken, $baru->accessToken->token);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'Toko Online',
        ]);
    }

    public function test_buat_token_menolak_kemampuan_tidak_dikenal(): void
    {
        $user = User::factory()->create();
        $service = app(ApiTokenService::class);

        $this->expectException(InvalidArgumentException::class);

        $service->create($user, 'Token Nakal', ['admin:semua']);
    }

    public function test_buat_token_menolak_tanpa_kemampuan(): void
    {
        $user = User::factory()->create();
        $service = app(ApiTokenService::class);

        $this->expectException(InvalidArgumentException::class);

        $service->create($user, 'Token Kosong', []);
    }

    public function test_cabut_token_menghapus_token_dari_database(): void
    {
        $user = User::factory()->create();
        $service = app(ApiTokenService::class);

        $baru = $service->create($user, 'POS Mitra', [ApiTokenAbilities::BACA_PENJUALAN]);

        $service->revoke($baru->accessToken);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $baru->accessToken->id,
        ]);
        $this->assertNull(PersonalAccessToken::find($baru->accessToken->id));
    }
}
