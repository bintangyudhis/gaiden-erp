<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\CashBankAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashBankAccount>
 */
class CashBankAccountFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement([CashBankAccount::TYPE_KAS, CashBankAccount::TYPE_BANK]);

        return [
            'account_id' => Account::factory(),
            'name' => $type === CashBankAccount::TYPE_BANK
                ? 'Bank '.fake()->randomElement(['BCA', 'Mandiri', 'BRI', 'BNI'])
                : 'Kas '.fake()->randomElement(['Kantor', 'Kecil', 'Operasional']),
            'type' => $type,
            'bank_name' => $type === CashBankAccount::TYPE_BANK ? fake()->randomElement(['BCA', 'Mandiri', 'BRI', 'BNI']) : null,
            'account_number' => $type === CashBankAccount::TYPE_BANK ? fake()->numerify('##########') : null,
            'opening_balance' => fake()->randomFloat(2, 0, 5000000),
            'is_active' => true,
            'description' => fake()->optional()->sentence(),
        ];
    }
}
