<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Payroll;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payroll>
 */
class PayrollFactory extends Factory
{
    public function definition(): array
    {
        $base = fake()->randomFloat(2, 3000000, 15000000);
        $allowances = fake()->randomFloat(2, 0, 2000000);
        $deductions = fake()->randomFloat(2, 0, 1000000);

        return [
            'employee_id' => Employee::factory(),
            'period' => fake()->unique()->dateTimeBetween('-12 months', 'now')->format('Y-m'),
            'base_salary' => $base,
            'allowances' => $allowances,
            'deductions' => $deductions,
            'total_salary' => max(0, $base + $allowances - $deductions),
            'status' => Payroll::STATUS_DRAFT,
            'paid_at' => null,
            'notes' => null,
        ];
    }
}
