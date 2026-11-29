<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'department_id' => Department::factory(),
            'designation_id' => Designation::factory(),
            'user_id' => null,
            'code' => fake()->unique()->regexify('KRY-[0-9]{4}'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'gender' => fake()->randomElement([Employee::GENDER_MALE, Employee::GENDER_FEMALE]),
            'birth_date' => fake()->dateTimeBetween('-50 years', '-20 years')->format('Y-m-d'),
            'hire_date' => fake()->dateTimeBetween('-5 years', 'now')->format('Y-m-d'),
            'base_salary' => fake()->randomFloat(2, 3000000, 15000000),
            'status' => Employee::STATUS_ACTIVE,
            'is_active' => true,
        ];
    }
}
