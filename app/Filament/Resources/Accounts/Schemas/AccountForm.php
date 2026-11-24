<?php

namespace App\Filament\Resources\Accounts\Schemas;

use App\Models\Account;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode Akun')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(20)
                    ->placeholder('1101'),
                TextInput::make('name')
                    ->label('Nama Akun')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Jenis')
                    ->options([
                        Account::TYPE_ASSET => 'Aset',
                        Account::TYPE_LIABILITY => 'Kewajiban',
                        Account::TYPE_EQUITY => 'Ekuitas',
                        Account::TYPE_REVENUE => 'Pendapatan',
                        Account::TYPE_EXPENSE => 'Beban',
                    ])
                    ->required(),
                Select::make('parent_id')
                    ->label('Akun Induk')
                    ->relationship('parent', 'name')
                    ->searchable()
                    ->preload()
                    ->helperText('Kosong bila akun ini induk. Akun induk hanya pengelompok, jurnal dicatat di akun anaknya.'),
                Select::make('normal_balance')
                    ->label('Saldo Normal')
                    ->options([
                        Account::NORMAL_DEBIT => 'Debit',
                        Account::NORMAL_CREDIT => 'Kredit',
                    ])
                    ->helperText('Kosong bila ingin mengikuti saldo normal jenis akun.'),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
                Textarea::make('description')
                    ->label('Keterangan')
                    ->columnSpanFull(),
            ]);
    }
}
