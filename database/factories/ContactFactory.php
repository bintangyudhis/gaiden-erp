<?php

namespace Database\Factories;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement([Contact::TYPE_CUSTOMER, Contact::TYPE_SUPPLIER]),
            'code' => fake()->unique()->regexify('[A-Z]{3}-[0-9]{4}'),
            'name' => fake()->name(),
            'company' => fake()->optional()->company(),
            'email' => fake()->boolean(70) ? fake()->unique()->safeEmail() : null,
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }
}
