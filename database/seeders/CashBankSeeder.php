<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\CashBankAccount;
use Illuminate\Database\Seeder;

class CashBankSeeder extends Seeder
{
    /**
     * Rekening kas dan bank contoh yang terhubung ke bagan akun:
     * Kas di Tangan (1102), Bank BCA (1201), Bank Mandiri (1202).
     * Hanya rekening dan saldo awalnya yang diisi; transaksi sengaja
     * tidak dibuat di sini supaya angka laporan keuangan dari data
     * contoh lain tidak berubah.
     */
    public function run(): void
    {
        $rekening = [
            ['account' => '1102', 'name' => 'Kas di Tangan', 'type' => CashBankAccount::TYPE_KAS, 'opening' => 10000000],
            ['account' => '1201', 'name' => 'Bank BCA', 'type' => CashBankAccount::TYPE_BANK, 'bank' => 'BCA', 'number' => '1234567890', 'opening' => 25000000],
            ['account' => '1202', 'name' => 'Bank Mandiri', 'type' => CashBankAccount::TYPE_BANK, 'bank' => 'Mandiri', 'number' => '0987654321', 'opening' => 0],
        ];

        foreach ($rekening as $data) {
            $account = Account::where('code', $data['account'])->first();

            if (! $account) {
                continue;
            }

            CashBankAccount::firstOrCreate(
                ['account_id' => $account->id],
                [
                    'name' => $data['name'],
                    'type' => $data['type'],
                    'bank_name' => $data['bank'] ?? null,
                    'account_number' => $data['number'] ?? null,
                    'opening_balance' => $data['opening'],
                    'is_active' => true,
                ],
            );
        }

    }
}
