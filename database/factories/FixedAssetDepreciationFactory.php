<?php

namespace Database\Factories;

use App\Models\FixedAsset;
use App\Models\FixedAssetDepreciation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FixedAssetDepreciation>
 */
class FixedAssetDepreciationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'fixed_asset_id' => FixedAsset::factory(),
            'journal_entry_id' => null,
            'period_date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-t'),
            'months' => fake()->numberBetween(1, 6),
            'amount' => fake()->randomFloat(2, 10000, 1000000),
        ];
    }
}
