<?php

namespace Tests\Feature;

use App\Filament\Widgets\AktivitasTerbaruWidget;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_dasbor_terbuka_untuk_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();
    }

    public function test_dasbor_ditolak_untuk_tamu(): void
    {
        $this->get('/admin')->assertRedirectContains('login');
    }

    public function test_widget_aktivitas_terbaru_menampilkan_log(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        Branch::create([
            'code' => 'CBG-001',
            'name' => 'Kantor Pusat',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(AktivitasTerbaruWidget::class)
            ->assertSee('Kantor Pusat')
            ->assertSee('dibuat');
    }
}
