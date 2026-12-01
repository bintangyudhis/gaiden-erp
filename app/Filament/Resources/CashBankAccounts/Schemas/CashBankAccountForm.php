<?php

namespace App\Filament\Resources\CashBankAccounts\Schemas;

use App\Models\Account;
use App\Models\CashBankAccount;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CashBankAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Rekening')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Jenis')
                    ->options([
                        CashBankAccount::TYPE_KAS => 'Kas',
                        CashBankAccount::TYPE_BANK => 'Bank',
                    ])
                    ->required()
                    ->live(),
                Select::make('account_id')
                    ->label('Akun Buku Besar')
                    ->relationship('account', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Account $record): string => $record->code.' - '.$record->name)
                    ->searchable()
                    ->preload()
                    ->required()
                    ->helperText('Akun kas atau bank di bagan akun yang saldonya mengikuti rekening ini.'),
                TextInput::make('bank_name')
                    ->label('Nama Bank')
                    ->maxLength(255)
                    ->visible(fn (callable $get): bool => $get('type') === CashBankAccount::TYPE_BANK),
                TextInput::make('account_number')
                    ->label('Nomor Rekening')
                    ->maxLength(255)
                    ->visible(fn (callable $get): bool => $get('type') === CashBankAccount::TYPE_BANK),
                TextInput::make('opening_balance')
                    ->label('Saldo Awal')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->minValue(0),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
                TextInput::make('description')
                    ->label('Keterangan')
                    ->maxLength(255),
            ]);
    }
}
