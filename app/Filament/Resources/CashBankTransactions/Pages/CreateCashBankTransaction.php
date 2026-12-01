<?php

namespace App\Filament\Resources\CashBankTransactions\Pages;

use App\Filament\Resources\CashBankTransactions\CashBankTransactionResource;
use App\Models\Account;
use App\Models\CashBankAccount;
use App\Services\CashBankService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCashBankTransaction extends CreateRecord
{
    protected static string $resource = CashBankTransactionResource::class;

    /**
     * Pencatatan selalu lewat CashBankService supaya transaksi dan
     * jurnal yang diposting terbentuk bersamaan dalam satu transaksi
     * basis data.
     */
    protected function handleRecordCreation(array $data): Model
    {
        return CashBankService::record(
            CashBankAccount::findOrFail($data['cash_bank_account_id']),
            Account::findOrFail($data['counter_account_id']),
            $data['type'],
            (float) $data['amount'],
            $data['date'],
            $data['description'],
            $data['reference_number'] ?? null,
            auth()->user(),
        );
    }
}
