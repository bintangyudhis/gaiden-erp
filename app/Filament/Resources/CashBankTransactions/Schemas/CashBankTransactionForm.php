<?php

namespace App\Filament\Resources\CashBankTransactions\Schemas;

use App\Models\Account;
use App\Models\CashBankTransaction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CashBankTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('cash_bank_account_id')
                    ->label('Rekening Kas/Bank')
                    ->relationship('cashBankAccount', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('type')
                    ->label('Jenis')
                    ->options([
                        CashBankTransaction::TYPE_IN => 'Masuk',
                        CashBankTransaction::TYPE_OUT => 'Keluar',
                    ])
                    ->required(),
                DatePicker::make('date')
                    ->label('Tanggal')
                    ->required()
                    ->native(false)
                    ->default(today()),
                TextInput::make('amount')
                    ->label('Jumlah')
                    ->numeric()
                    ->required()
                    ->minValue(1),
                Select::make('counter_account_id')
                    ->label('Akun Lawan')
                    ->relationship('counterAccount', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Account $record): string => $record->code.' - '.$record->name)
                    ->searchable()
                    ->preload()
                    ->required()
                    ->helperText('Akun pendapatan, beban, atau akun lain yang menjadi pasangan transaksi ini di buku besar.'),
                TextInput::make('description')
                    ->label('Keterangan')
                    ->required()
                    ->maxLength(255),
                TextInput::make('reference_number')
                    ->label('Nomor Referensi')
                    ->maxLength(255),
            ]);
    }
}
