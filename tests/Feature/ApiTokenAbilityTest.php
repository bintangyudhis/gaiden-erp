<?php

namespace Tests\Feature;

use App\Models\LeadStage;
use App\Models\User;
use App\Support\ApiTokenAbilities;
use Database\Seeders\CrmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTokenAbilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CrmSeeder::class);
    }

    public function test_token_hanya_boleh_memakai_endpoint_sesuai_kemampuannya(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Toko Online', [ApiTokenAbilities::BACA_PRODUK]);

        $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken])
            ->getJson('/api/v1/produk')
            ->assertOk();

        $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken])
            ->getJson('/api/v1/crm/leads')
            ->assertForbidden();
    }

    public function test_token_baca_crm_tidak_boleh_menulis_lead(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('CRM Baca', [ApiTokenAbilities::BACA_CRM]);

        $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken])
            ->getJson('/api/v1/crm/leads')
            ->assertOk();

        $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken])
            ->postJson('/api/v1/crm/leads', ['name' => 'Calon Pelanggan'])
            ->assertForbidden();
    }

    public function test_token_tulis_crm_boleh_membuat_lead(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('CRM Tulis', [ApiTokenAbilities::BACA_CRM, ApiTokenAbilities::TULIS_CRM]);
        $tahapBaru = LeadStage::where('name', 'Baru')->firstOrFail();

        $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken])
            ->postJson('/api/v1/crm/leads', ['name' => 'Calon Pelanggan', 'lead_stage_id' => $tahapBaru->id])
            ->assertCreated();
    }

    public function test_token_yang_dicabut_ditolak(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Sementara', [ApiTokenAbilities::BACA_PRODUK]);

        $token->accessToken->delete();

        $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken])
            ->getJson('/api/v1/produk')
            ->assertUnauthorized();
    }
}
