<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Payroll;
use InvalidArgumentException;

class PayrollCalculator
{
    /**
     * Buat atau perbarui slip gaji karyawan untuk satu periode.
     * Periode memakai format YYYY-MM, contoh: 2026-11.
     */
    public function calculate(Employee $employee, string $period, float $allowances = 0, float $deductions = 0): Payroll
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw new InvalidArgumentException('Periode harus memakai format YYYY-MM, contoh: 2026-11.');
        }

        if ($allowances < 0 || $deductions < 0) {
            throw new InvalidArgumentException('Tunjangan dan potongan tidak boleh negatif.');
        }

        $payroll = Payroll::firstOrNew([
            'employee_id' => $employee->id,
            'period' => $period,
        ]);

        $payroll->base_salary = $employee->base_salary;
        $payroll->allowances = $allowances;
        $payroll->deductions = $deductions;
        $payroll->total_salary = $payroll->calculateTotal();
        $payroll->status ??= Payroll::STATUS_DRAFT;
        $payroll->save();

        return $payroll;
    }
}
