<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\CashBankAccount;
use App\Models\CashBankTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashBankTransaction>
 */
class CashBankTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cash_bank_account_id' => CashBankAccount::factory(),
            'counter_account_id' => Account::factory(),
            'journal_entry_id' => null,
            'created_by_id' => null,
            'date' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'type' => fake()->randomElement([CashBankTransaction::TYPE_IN, CashBankTransaction::TYPE_OUT]),
            'amount' => fake()->randomFloat(2, 10000, 1000000),
            'description' => fake()->sentence(3),
            'reference_number' => fake()->optional()->bothify('REF-####'),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
