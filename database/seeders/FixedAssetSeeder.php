<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\FixedAsset;
use Illuminate\Database\Seeder;

class FixedAssetSeeder extends Seeder
{
    /**
     * Dua aset tetap contoh yang terhubung ke bagan akun: Peralatan
     * Kantor (1501) dan Kendaraan (1502), keduanya disusutkan ke
     * Akumulasi Penyusutan Peralatan (1510) dan Beban Penyusutan
     * (5700). Penyusutan tidak dibukukan di seeder, pemilik bisa
     * menjalankannya dari tombol Bukukan Penyusutan.
     */
    public function run(): void
    {
        $akumulasi = Account::where('code', '1510')->first();
        $beban = Account::where('code', '5700')->first();

        if (! $akumulasi || ! $beban) {
            return;
        }

        $aset = [
            [
                'code' => 'AST-0001',
                'name' => 'Laptop Kantor',
                'category' => FixedAsset::CATEGORY_PERALATAN,
                'account' => '1501',
                'date' => today()->copy()->subMonths(6)->startOfMonth()->toDateString(),
                'cost' => 12000000,
                'life' => 48,
            ],
            [
                'code' => 'AST-0002',
                'name' => 'Mobil Operasional',
                'category' => FixedAsset::CATEGORY_KENDARAAN,
                'account' => '1502',
                'date' => today()->copy()->subMonths(12)->startOfMonth()->toDateString(),
                'cost' => 180000000,
                'life' => 96,
            ],
        ];

        foreach ($aset as $data) {
            $account = Account::where('code', $data['account'])->first();

            if (! $account) {
                continue;
            }

            FixedAsset::firstOrCreate(
                ['code' => $data['code']],
                [
                    'name' => $data['name'],
                    'category' => $data['category'],
                    'account_id' => $account->id,
                    'accumulated_account_id' => $akumulasi->id,
                    'expense_account_id' => $beban->id,
                    'acquisition_date' => $data['date'],
                    'acquisition_cost' => $data['cost'],
                    'salvage_value' => 0,
                    'useful_life_months' => $data['life'],
                    'status' => FixedAsset::STATUS_ACTIVE,
                ],
            );
        }
    }
}
