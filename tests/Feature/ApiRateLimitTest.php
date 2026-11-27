<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_mengirim_header_batas_laju(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $response = $this->getJson('/api/v1/produk');

        $response->assertOk();
        $response->assertHeader('X-RateLimit-Limit', '60');
        $this->assertNotNull($response->headers->get('X-RateLimit-Remaining'));
    }

    public function test_api_menolak_setelah_melewati_batas_laju(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/produk')->assertOk();
        }

        $this->getJson('/api/v1/produk')->assertStatus(429);
    }
}
