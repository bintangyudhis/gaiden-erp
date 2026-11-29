<?php

namespace Database\Factories;

use App\Models\CompanySetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanySetting>
 */
class CompanySettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group' => 'perusahaan',
            'key' => fake()->unique()->slug(),
            'value' => fake()->sentence(),
            'type' => CompanySetting::TYPE_TEXT,
        ];
    }
}
