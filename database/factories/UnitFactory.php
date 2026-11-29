<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    public function definition(): array
    {
        [$name, $symbol] = fake()->randomElement([
            ['Buah', 'pcs'],
            ['Kilogram', 'kg'],
            ['Liter', 'L'],
            ['Meter', 'm'],
            ['Karton', 'karton'],
            ['Lusin', 'lusin'],
            ['Pack', 'pack'],
            ['Dus', 'dus'],
        ]);

        return [
            'code' => fake()->unique()->regexify('[A-Z]{3}'),
            'name' => $name,
            'symbol' => $symbol,
            'is_active' => true,
        ];
    }
}
