<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    public function definition(): array
    {
        $start = Carbon::parse(fake()->dateTimeBetween('-7 days', '+14 days'));

        return [
            'employee_id' => Employee::factory(),
            'leave_type_id' => LeaveType::factory(),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $start->copy()->addDays(2)->format('Y-m-d'),
            'reason' => fake()->sentence(),
            'status' => LeaveRequest::STATUS_PENDING,
            'approved_by' => null,
            'approved_at' => null,
            'notes' => null,
        ];
    }
}
