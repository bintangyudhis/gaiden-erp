<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class AccountingSeeder extends Seeder
{
    /**
     * Bagan akun standar perusahaan dagang, mengikuti pola Aureus ERP:
     * 1xxx aset, 2xxx kewajiban, 3xxx ekuitas, 4xxx pendapatan,
     * 5xxx beban. Akun induk hanya pengelompok, jurnal dicatat di
     * akun anaknya.
     */
    public function run(): void
    {
        $accounts = [
            ['code' => '1100', 'name' => 'Kas', 'type' => Account::TYPE_ASSET],
            ['code' => '1101', 'name' => 'Kas Kecil', 'type' => Account::TYPE_ASSET, 'parent' => '1100'],
            ['code' => '1102', 'name' => 'Kas di Tangan', 'type' => Account::TYPE_ASSET, 'parent' => '1100'],
            ['code' => '1200', 'name' => 'Bank', 'type' => Account::TYPE_ASSET],
            ['code' => '1201', 'name' => 'Bank BCA', 'type' => Account::TYPE_ASSET, 'parent' => '1200'],
            ['code' => '1202', 'name' => 'Bank Mandiri', 'type' => Account::TYPE_ASSET, 'parent' => '1200'],
            ['code' => '1300', 'name' => 'Piutang Usaha', 'type' => Account::TYPE_ASSET],
            ['code' => '1400', 'name' => 'Persediaan Barang', 'type' => Account::TYPE_ASSET],
            ['code' => '1500', 'name' => 'Aset Tetap', 'type' => Account::TYPE_ASSET],
            ['code' => '1501', 'name' => 'Peralatan Kantor', 'type' => Account::TYPE_ASSET, 'parent' => '1500'],
            ['code' => '1502', 'name' => 'Kendaraan', 'type' => Account::TYPE_ASSET, 'parent' => '1500'],
            ['code' => '1510', 'name' => 'Akumulasi Penyusutan Peralatan', 'type' => Account::TYPE_ASSET, 'parent' => '1500'],
            ['code' => '2100', 'name' => 'Hutang Usaha', 'type' => Account::TYPE_LIABILITY],
            ['code' => '2200', 'name' => 'Hutang Gaji', 'type' => Account::TYPE_LIABILITY],
            ['code' => '2300', 'name' => 'Hutang PPN Keluaran', 'type' => Account::TYPE_LIABILITY],
            ['code' => '3100', 'name' => 'Modal Pemilik', 'type' => Account::TYPE_EQUITY],
            ['code' => '3200', 'name' => 'Laba Ditahan', 'type' => Account::TYPE_EQUITY],
            ['code' => '3300', 'name' => 'Prive Pemilik', 'type' => Account::TYPE_EQUITY],
            ['code' => '4100', 'name' => 'Pendapatan Penjualan', 'type' => Account::TYPE_REVENUE],
            ['code' => '4200', 'name' => 'Pendapatan Jasa', 'type' => Account::TYPE_REVENUE],
            ['code' => '4300', 'name' => 'Pendapatan Lain-lain', 'type' => Account::TYPE_REVENUE],
            ['code' => '5100', 'name' => 'Beban Pokok Penjualan', 'type' => Account::TYPE_EXPENSE],
            ['code' => '5200', 'name' => 'Beban Gaji', 'type' => Account::TYPE_EXPENSE],
            ['code' => '5300', 'name' => 'Beban Sewa', 'type' => Account::TYPE_EXPENSE],
            ['code' => '5400', 'name' => 'Beban Listrik dan Air', 'type' => Account::TYPE_EXPENSE],
            ['code' => '5500', 'name' => 'Beban Transportasi', 'type' => Account::TYPE_EXPENSE],
            ['code' => '5600', 'name' => 'Beban Perlengkapan Kantor', 'type' => Account::TYPE_EXPENSE],
            ['code' => '5700', 'name' => 'Beban Penyusutan', 'type' => Account::TYPE_EXPENSE],
            ['code' => '5800', 'name' => 'Beban Lain-lain', 'type' => Account::TYPE_EXPENSE],
        ];

        foreach ($accounts as $data) {
            $parentCode = $data['parent'] ?? null;
            unset($data['parent']);

            $data['parent_id'] = $parentCode
                ? Account::where('code', $parentCode)->first()?->id
                : null;

            // Saldo normal diisi eksplisit karena DatabaseSeeder memakai
            // WithoutModelEvents sehingga event creating model tidak jalan.
            $data['normal_balance'] = Account::TYPES[$data['type']];

            Account::firstOrCreate(['code' => $data['code']], $data);
        }

        $this->seedContohJurnal();
    }

    /** Satu jurnal contoh yang sudah diposting: modal awal pemilik. */
    private function seedContohJurnal(): void
    {
        $kas = Account::where('code', '1102')->first();
        $modal = Account::where('code', '3100')->first();

        if (! $kas || ! $modal) {
            return;
        }

        $entry = \App\Models\JournalEntry::firstOrCreate(
            ['reference_number' => 'MODAL-AWAL'],
            [
                // Nomor diisi eksplisit karena DatabaseSeeder memakai
                // WithoutModelEvents sehingga event creating model tidak jalan.
                'number' => \App\Models\JournalEntry::generateNumber(\App\Models\JournalEntry::DOCUMENT_PREFIX),
                'date' => today(),
                'description' => 'Setoran modal awal pemilik',
                'reference_type' => 'Modal',
                'status' => \App\Models\JournalEntry::STATUS_DRAFT,
            ],
        );

        if ($entry->lines()->exists()) {
            return;
        }

        $entry->lines()->createMany([
            ['account_id' => $kas->id, 'debit' => 10000000, 'credit' => 0, 'description' => 'Kas diterima dari pemilik'],
            ['account_id' => $modal->id, 'debit' => 0, 'credit' => 10000000, 'description' => 'Modal disetor pemilik'],
        ]);

        $entry->post();
    }
}
