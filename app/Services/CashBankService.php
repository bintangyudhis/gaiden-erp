<?php

namespace App\Services;

use App\Models\Account;
use App\Models\CashBankAccount;
use App\Models\CashBankTransaction;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CashBankService
{
    /**
     * Catat transaksi kas atau bank beserta jurnalnya. Transaksi masuk
     * mendebit akun kas/bank dan mengkredit akun lawan, transaksi
     * keluar sebaliknya. Jurnal langsung diposting supaya saldo buku
     * besar akun pasangannya selalu sama dengan saldo rekening di
     * modul ini.
     */
    public static function record(
        CashBankAccount $cashBankAccount,
        Account $counterAccount,
        string $type,
        float $amount,
        string $date,
        string $description,
        ?string $referenceNumber = null,
        ?User $user = null,
    ): CashBankTransaction {
        if (! in_array($type, [CashBankTransaction::TYPE_IN, CashBankTransaction::TYPE_OUT], true)) {
            throw new InvalidArgumentException('Jenis transaksi kas bank harus masuk atau keluar.');
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException('Jumlah transaksi kas bank harus lebih dari nol.');
        }

        if ($counterAccount->isHeader()) {
            throw new InvalidArgumentException('Akun lawan harus akun anak, bukan akun induk.');
        }

        return DB::transaction(function () use ($cashBankAccount, $counterAccount, $type, $amount, $date, $description, $referenceNumber, $user) {
            $ledgerAccount = $cashBankAccount->account;

            $masuk = $type === CashBankTransaction::TYPE_IN;

            $entry = JournalEntry::create([
                // Nomor diisi eksplisit karena saat seeding model event
                // dimatikan oleh WithoutModelEvents di DatabaseSeeder.
                'number' => JournalEntry::generateNumber(JournalEntry::DOCUMENT_PREFIX),
                'date' => $date,
                'description' => $description,
                'reference_type' => $cashBankAccount->type === CashBankAccount::TYPE_BANK ? 'Bank' : 'Kas',
                'reference_number' => $referenceNumber,
                'status' => JournalEntry::STATUS_DRAFT,
                'created_by_id' => $user?->id ?? auth()->id(),
            ]);

            $entry->lines()->createMany([
                [
                    'account_id' => $ledgerAccount->id,
                    'debit' => $masuk ? $amount : 0,
                    'credit' => $masuk ? 0 : $amount,
                    'description' => $description,
                ],
                [
                    'account_id' => $counterAccount->id,
                    'debit' => $masuk ? 0 : $amount,
                    'credit' => $masuk ? $amount : 0,
                    'description' => $description,
                ],
            ]);

            $entry->post($user);

            return CashBankTransaction::create([
                'cash_bank_account_id' => $cashBankAccount->id,
                'counter_account_id' => $counterAccount->id,
                'journal_entry_id' => $entry->id,
                'created_by_id' => $user?->id ?? auth()->id(),
                'date' => $date,
                'type' => $type,
                'amount' => $amount,
                'description' => $description,
                'reference_number' => $referenceNumber,
            ]);
        });
    }
}
