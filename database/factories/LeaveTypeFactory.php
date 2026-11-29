<?php

namespace Database\Factories;

use App\Models\LeaveType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveType>
 */
class LeaveTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->regexify('CT-[0-9]{3}'),
            'name' => fake()->randomElement([
                'Cuti Tahunan',
                'Cuti Sakit',
                'Cuti Melahirkan',
                'Izin Pribadi',
                'Cuti Besar',
            ]),
            'max_days_per_year' => 12,
            'is_paid' => true,
            'is_active' => true,
        ];
    }
}
