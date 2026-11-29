<?php

namespace Database\Factories;

use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalEntry>
 */
class JournalEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'description' => fake()->sentence(),
            'reference_type' => null,
            'reference_number' => null,
            'status' => JournalEntry::STATUS_DRAFT,
            'created_by_id' => null,
            'posted_by_id' => null,
            'posted_at' => null,
            'notes' => null,
        ];
    }
}
