<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\FixedAsset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FixedAsset>
 */
class FixedAssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'AST-'.fake()->unique()->numerify('####'),
            'name' => ucfirst(fake()->words(2, true)),
            'category' => fake()->randomElement(array_keys(FixedAsset::CATEGORIES)),
            'account_id' => Account::factory(),
            'accumulated_account_id' => Account::factory(),
            'expense_account_id' => Account::factory(),
            'acquisition_date' => fake()->dateTimeBetween('-2 years', '-1 month')->format('Y-m-d'),
            'acquisition_cost' => fake()->randomFloat(2, 1000000, 50000000),
            'salvage_value' => 0,
            'useful_life_months' => fake()->randomElement([12, 24, 36, 48, 60]),
            'status' => FixedAsset::STATUS_ACTIVE,
            'last_depreciation_date' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
