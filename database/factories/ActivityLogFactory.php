<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => ActivityLog::ACTION_CREATED,
            'subject_type' => Branch::class,
            'subject_id' => 1,
            'subject_label' => fake()->words(2, true),
            'changes' => ['nama' => ['lama' => 'Lama', 'baru' => 'Baru']],
            'ip_address' => '127.0.0.1',
        ];
    }
}
