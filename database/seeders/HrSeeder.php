<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\LeaveType;
use Illuminate\Database\Seeder;

class HrSeeder extends Seeder
{
    public function run(): void
    {
        $keuangan = Department::create([
            'code' => 'DPT-KEU',
            'name' => 'Keuangan',
            'description' => 'Mengelola keuangan, akuntansi, dan pajak perusahaan.',
            'is_active' => true,
        ]);
        $operasional = Department::create([
            'code' => 'DPT-OPS',
            'name' => 'Operasional',
            'description' => 'Mengelola gudang, pengiriman, dan operasional harian.',
            'is_active' => true,
        ]);
        $teknologi = Department::create([
            'code' => 'DPT-TI',
            'name' => 'Teknologi Informasi',
            'description' => 'Mengelola sistem, aplikasi, dan infrastruktur TI.',
            'is_active' => true,
        ]);

        $manajerKeuangan = Designation::create([
            'department_id' => $keuangan->id,
            'code' => 'JBT-MK',
            'name' => 'Manajer Keuangan',
            'is_active' => true,
        ]);
        $stafAkuntansi = Designation::create([
            'department_id' => $keuangan->id,
            'code' => 'JBT-SA',
            'name' => 'Staf Akuntansi',
            'is_active' => true,
        ]);
        $stafGudang = Designation::create([
            'department_id' => $operasional->id,
            'code' => 'JBT-SG',
            'name' => 'Staf Gudang',
            'is_active' => true,
        ]);
        $programmer = Designation::create([
            'department_id' => $teknologi->id,
            'code' => 'JBT-PRG',
            'name' => 'Programmer',
            'is_active' => true,
        ]);

        $pusat = Branch::where('code', 'CBG-PST')->first();

        Employee::create([
            'branch_id' => $pusat?->id,
            'department_id' => $keuangan->id,
            'designation_id' => $manajerKeuangan->id,
            'code' => 'KRY-0001',
            'name' => 'Siti Rahma',
            'email' => 'siti.rahma@gaiden.local',
            'phone' => '0812-1111-2222',
            'gender' => Employee::GENDER_FEMALE,
            'hire_date' => '2024-01-15',
            'base_salary' => 8500000,
            'status' => Employee::STATUS_ACTIVE,
            'is_active' => true,
        ]);
        Employee::create([
            'branch_id' => $pusat?->id,
            'department_id' => $keuangan->id,
            'designation_id' => $stafAkuntansi->id,
            'code' => 'KRY-0002',
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@gaiden.local',
            'phone' => '0812-3333-4444',
            'gender' => Employee::GENDER_MALE,
            'hire_date' => '2024-03-01',
            'base_salary' => 5200000,
            'status' => Employee::STATUS_ACTIVE,
            'is_active' => true,
        ]);
        Employee::create([
            'branch_id' => $pusat?->id,
            'department_id' => $teknologi->id,
            'designation_id' => $programmer->id,
            'code' => 'KRY-0003',
            'name' => 'Andi Pratama',
            'email' => 'andi.pratama@gaiden.local',
            'phone' => '0812-5555-6666',
            'gender' => Employee::GENDER_MALE,
            'hire_date' => '2025-06-02',
            'base_salary' => 7000000,
            'status' => Employee::STATUS_ACTIVE,
            'is_active' => true,
        ]);

        LeaveType::create([
            'code' => 'CT-THN',
            'name' => 'Cuti Tahunan',
            'max_days_per_year' => 12,
            'is_paid' => true,
            'is_active' => true,
        ]);
        LeaveType::create([
            'code' => 'CT-SKT',
            'name' => 'Cuti Sakit',
            'max_days_per_year' => 12,
            'is_paid' => true,
            'is_active' => true,
        ]);
        LeaveType::create([
            'code' => 'CT-MLH',
            'name' => 'Cuti Melahirkan',
            'max_days_per_year' => 90,
            'is_paid' => true,
            'is_active' => true,
        ]);
    }
}
