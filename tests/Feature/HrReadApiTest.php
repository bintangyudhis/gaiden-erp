<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Models\User;
use App\Support\ApiTokenAbilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrReadApiTest extends TestCase
{
    use RefreshDatabase;

    protected Employee $karyawan;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::create(['code' => 'CBG-001', 'name' => 'Kantor Pusat', 'is_active' => true]);
        $department = Department::create(['branch_id' => $branch->id, 'code' => 'DPT-001', 'name' => 'Keuangan', 'is_active' => true]);
        $designation = Designation::create(['department_id' => $department->id, 'code' => 'JBT-001', 'name' => 'Staf', 'is_active' => true]);

        $this->karyawan = Employee::create([
            'branch_id' => $branch->id,
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'code' => 'KRY-0001',
            'name' => 'Budi Santoso',
            'hire_date' => '2024-01-15',
            'base_salary' => 5200000,
            'status' => Employee::STATUS_ACTIVE,
            'is_active' => true,
        ]);
    }

    protected function sebagaiTokenHr(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('HR', [ApiTokenAbilities::BACA_HR]);

        $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken]);
    }

    public function test_api_absensi_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/v1/hr/absensi')->assertUnauthorized();
    }

    public function test_api_absensi_bisa_difilter_tanggal(): void
    {
        Attendance::create([
            'employee_id' => $this->karyawan->id,
            'date' => '2026-11-26',
            'check_in' => '07:55:00',
            'check_out' => '17:00:00',
            'status' => Attendance::STATUS_PRESENT,
        ]);
        Attendance::create([
            'employee_id' => $this->karyawan->id,
            'date' => '2026-11-25',
            'check_in' => '08:10:00',
            'check_out' => '17:00:00',
            'status' => Attendance::STATUS_LATE,
        ]);

        $this->sebagaiTokenHr();

        $response = $this->getJson('/api/v1/hr/absensi?date=2026-11-26');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('hadir', $response->json('data.0.status'));
        $this->assertSame('Budi Santoso', $response->json('data.0.employee.name'));
    }

    public function test_api_cuti_bisa_difilter_status(): void
    {
        $type = LeaveType::create(['code' => 'CT-THN', 'name' => 'Cuti Tahunan', 'max_days_per_year' => 12, 'is_paid' => true, 'is_active' => true]);

        LeaveRequest::create([
            'employee_id' => $this->karyawan->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-23',
            'reason' => 'Libur akhir tahun',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        $this->sebagaiTokenHr();

        $response = $this->getJson('/api/v1/hr/cuti?status=diajukan');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Cuti Tahunan', $response->json('data.0.leave_type.name'));
    }

    public function test_api_penggajian_bisa_difilter_periode(): void
    {
        Payroll::create([
            'employee_id' => $this->karyawan->id,
            'period' => '2026-11',
            'base_salary' => 5200000,
            'allowances' => 500000,
            'deductions' => 0,
            'total_salary' => 5700000,
            'status' => Payroll::STATUS_FINAL,
        ]);

        $this->sebagaiTokenHr();

        $response = $this->getJson('/api/v1/hr/penggajian?period=2026-11');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('2026-11', $response->json('data.0.period'));
        $this->assertSame('final', $response->json('data.0.status'));
    }

    public function test_api_hr_ditolak_token_tanpa_kemampuan_hr(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Produk Saja', [ApiTokenAbilities::BACA_PRODUK]);

        $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken])
            ->getJson('/api/v1/hr/absensi')
            ->assertForbidden();
    }
}
