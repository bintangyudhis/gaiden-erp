<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HrApiTest extends TestCase
{
    use RefreshDatabase;

    protected function buatKaryawan(string $code, string $name, bool $active = true): Employee
    {
        $branch = Branch::firstOrCreate(['code' => 'CBG-001'], ['name' => 'Kantor Pusat', 'is_active' => true]);
        $department = Department::firstOrCreate(['code' => 'DPT-001'], ['branch_id' => $branch->id, 'name' => 'Keuangan', 'is_active' => true]);
        $designation = Designation::firstOrCreate(['code' => 'JBT-001'], ['department_id' => $department->id, 'name' => 'Staf', 'is_active' => true]);

        return Employee::create([
            'branch_id' => $branch->id,
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'code' => $code,
            'name' => $name,
            'hire_date' => '2024-01-15',
            'base_salary' => 5200000,
            'status' => Employee::STATUS_ACTIVE,
            'is_active' => $active,
        ]);
    }

    public function test_api_karyawan_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/v1/karyawan')->assertUnauthorized();
    }

    public function test_api_daftar_karyawan_dengan_token(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->buatKaryawan('KRY-0001', 'Budi Santoso');
        $this->buatKaryawan('KRY-0002', 'Karyawan Nonaktif', false);

        $response = $this->getJson('/api/v1/karyawan');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('KRY-0001', $response->json('data.0.code'));
        $this->assertSame('Keuangan', $response->json('data.0.department.name'));
    }

    public function test_api_daftar_karyawan_bisa_dicari(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->buatKaryawan('KRY-0001', 'Budi Santoso');
        $this->buatKaryawan('KRY-0002', 'Siti Rahma');

        $response = $this->getJson('/api/v1/karyawan?search=Siti');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Siti Rahma', $response->json('data.0.name'));
    }
}
