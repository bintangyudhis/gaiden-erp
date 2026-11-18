<?php

namespace Tests\Feature;

use App\Filament\Widgets\HrStatsWidget;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\PayrollCalculator;
use Database\Seeders\HrSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class HrTest extends TestCase
{
    use RefreshDatabase;

    protected function buatKaryawan(array $overrides = []): Employee
    {
        $branch = Branch::create(['code' => 'CBG-001', 'name' => 'Kantor Pusat', 'is_active' => true]);
        $department = Department::create(['branch_id' => $branch->id, 'code' => 'DPT-001', 'name' => 'Keuangan', 'is_active' => true]);
        $designation = Designation::create(['department_id' => $department->id, 'code' => 'JBT-001', 'name' => 'Staf', 'is_active' => true]);

        return Employee::create(array_merge([
            'branch_id' => $branch->id,
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'code' => 'KRY-0001',
            'name' => 'Budi Santoso',
            'hire_date' => '2024-01-15',
            'base_salary' => 5200000,
            'status' => Employee::STATUS_ACTIVE,
            'is_active' => true,
        ], $overrides));
    }

    public function test_departemen_jabatan_karyawan_berelasi(): void
    {
        $employee = $this->buatKaryawan();

        $this->assertSame('Keuangan', $employee->department->name);
        $this->assertSame('Staf', $employee->designation->name);
        $this->assertSame('Kantor Pusat', $employee->branch->name);
        $this->assertTrue($employee->isActive());
        $this->assertSame('5200000.00', $employee->base_salary);
    }

    public function test_kode_karyawan_tidak_boleh_ganda(): void
    {
        $this->buatKaryawan();

        $this->expectException(QueryException::class);

        $this->buatKaryawan(['name' => 'Karyawan Lain']);
    }

    public function test_absensi_satu_karyawan_satu_hari(): void
    {
        $employee = $this->buatKaryawan();

        Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-11-18',
            'check_in' => '07:55:00',
            'check_out' => '17:00:00',
            'status' => Attendance::STATUS_PRESENT,
        ]);

        $this->expectException(QueryException::class);

        Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-11-18',
            'check_in' => '08:00:00',
            'status' => Attendance::STATUS_PRESENT,
        ]);
    }

    public function test_absensi_hitung_menit_kerja_dan_terlambat(): void
    {
        $employee = $this->buatKaryawan();

        $tepat = Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-11-18',
            'check_in' => '07:55:00',
            'check_out' => '17:00:00',
            'status' => Attendance::STATUS_PRESENT,
        ]);

        $terlambat = Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-11-19',
            'check_in' => '08:30:00',
            'check_out' => '17:00:00',
            'status' => Attendance::STATUS_LATE,
        ]);

        $this->assertFalse($tepat->isLate());
        $this->assertSame(545, $tepat->workMinutes());
        $this->assertTrue($terlambat->isLate());
        $this->assertSame(510, $terlambat->workMinutes());
    }

    public function test_absensi_tanpa_jam_keluar_menit_kerja_null(): void
    {
        $employee = $this->buatKaryawan();

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-11-18',
            'check_in' => '07:55:00',
            'status' => Attendance::STATUS_PRESENT,
        ]);

        $this->assertNull($attendance->workMinutes());
    }

    public function test_cuti_hitung_jumlah_hari(): void
    {
        $employee = $this->buatKaryawan();
        $type = LeaveType::create(['code' => 'CT-THN', 'name' => 'Cuti Tahunan', 'max_days_per_year' => 12, 'is_paid' => true, 'is_active' => true]);

        $request = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-23',
            'reason' => 'Libur akhir tahun',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        $this->assertSame(3, $request->totalDays());
        $this->assertTrue($request->isPending());
    }

    public function test_cuti_disetujui_dan_ditolak(): void
    {
        $employee = $this->buatKaryawan();
        $approver = User::factory()->create();
        $type = LeaveType::create(['code' => 'CT-THN', 'name' => 'Cuti Tahunan', 'max_days_per_year' => 12, 'is_paid' => true, 'is_active' => true]);

        $disetujui = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-22',
            'reason' => 'Libur akhir tahun',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);
        $disetujui->approve($approver);

        $this->assertSame(LeaveRequest::STATUS_APPROVED, $disetujui->fresh()->status);
        $this->assertSame($approver->id, $disetujui->fresh()->approved_by);
        $this->assertNotNull($disetujui->fresh()->approved_at);

        $ditolak = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-12-28',
            'end_date' => '2026-12-29',
            'reason' => 'Keperluan keluarga',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);
        $ditolak->reject($approver);

        $this->assertSame(LeaveRequest::STATUS_REJECTED, $ditolak->fresh()->status);
    }

    public function test_cuti_yang_sudah_diputuskan_tidak_bisa_diubah(): void
    {
        $employee = $this->buatKaryawan();
        $approver = User::factory()->create();
        $type = LeaveType::create(['code' => 'CT-THN', 'name' => 'Cuti Tahunan', 'max_days_per_year' => 12, 'is_paid' => true, 'is_active' => true]);

        $request = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-22',
            'reason' => 'Libur akhir tahun',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);
        $request->approve($approver);

        $this->expectException(LogicException::class);

        $request->reject($approver);
    }

    public function test_penghitung_gaji(): void
    {
        $employee = $this->buatKaryawan();

        $payroll = (new PayrollCalculator)->calculate($employee, '2026-11', 500000, 200000);

        $this->assertSame('5200000.00', $payroll->base_salary);
        $this->assertSame('5500000.00', $payroll->total_salary);
        $this->assertSame('draft', $payroll->status);
    }

    public function test_penghitung_gaji_tolak_periode_salah(): void
    {
        $employee = $this->buatKaryawan();

        $this->expectException(InvalidArgumentException::class);

        (new PayrollCalculator)->calculate($employee, '11-2026');
    }

    public function test_penghitung_gaji_tidak_pernah_negatif(): void
    {
        $employee = $this->buatKaryawan();

        $payroll = (new PayrollCalculator)->calculate($employee, '2026-11', 0, 99999999);

        $this->assertSame('0.00', $payroll->total_salary);
    }

    public function test_gaji_bisa_ditandai_dibayar(): void
    {
        $employee = $this->buatKaryawan();

        $payroll = (new PayrollCalculator)->calculate($employee, '2026-11');
        $payroll->markAsPaid();

        $this->assertTrue($payroll->fresh()->isPaid());
        $this->assertNotNull($payroll->fresh()->paid_at);
    }

    public function test_seeder_hr_mengisi_data(): void
    {
        $this->seed(MasterDataSeeder::class);
        $this->seed(HrSeeder::class);

        $this->assertSame(3, Department::count());
        $this->assertSame(4, Designation::count());
        $this->assertSame(3, Employee::count());
        $this->assertSame(3, LeaveType::count());
    }

    public function test_halaman_resource_hr_terbuka_untuk_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->get('/admin/departments')
            ->assertOk();
        $this->actingAs($admin)
            ->get('/admin/designations')
            ->assertOk();
        $this->actingAs($admin)
            ->get('/admin/employees')
            ->assertOk();
        $this->actingAs($admin)
            ->get('/admin/attendances')
            ->assertOk();
        $this->actingAs($admin)
            ->get('/admin/leave-types')
            ->assertOk();
        $this->actingAs($admin)
            ->get('/admin/leave-requests')
            ->assertOk();
        $this->actingAs($admin)
            ->get('/admin/payrolls')
            ->assertOk();
    }

    public function test_halaman_resource_hr_ditolak_untuk_kasir(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $kasir = User::factory()->create();
        $kasir->assignRole('Kasir');

        $this->actingAs($kasir)
            ->get('/admin/employees')
            ->assertForbidden();
    }

    public function test_widget_hr_menampilkan_statistik(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->buatKaryawan();

        $this->actingAs($admin);

        Livewire::test(HrStatsWidget::class)
            ->assertSee('Karyawan')
            ->assertSee('Absensi Hari Ini')
            ->assertSee('Cuti Menunggu');
    }
}
