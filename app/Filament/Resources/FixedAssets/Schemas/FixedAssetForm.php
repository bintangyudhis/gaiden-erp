<?php

namespace App\Filament\Resources\FixedAssets\Schemas;

use App\Models\Account;
use App\Models\FixedAsset;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FixedAssetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode Aset')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->label('Nama Aset')
                    ->required()
                    ->maxLength(255),
                Select::make('category')
                    ->label('Kategori')
                    ->options(FixedAsset::CATEGORIES)
                    ->required(),
                DatePicker::make('acquisition_date')
                    ->label('Tanggal Perolehan')
                    ->required()
                    ->native(false),
                TextInput::make('acquisition_cost')
                    ->label('Harga Perolehan')
                    ->numeric()
                    ->required()
                    ->minValue(0),
                TextInput::make('salvage_value')
                    ->label('Nilai Sisa')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->minValue(0),
                TextInput::make('useful_life_months')
                    ->label('Umur Manfaat (bulan)')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->helperText('Penyusutan garis lurus dihitung per bulan penuh dari harga perolehan dikurangi nilai sisa.'),
                Select::make('account_id')
                    ->label('Akun Aset')
                    ->relationship('account', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Account $record): string => $record->code.' - '.$record->name)
                    ->searchable()
                    ->preload(),
                Select::make('accumulated_account_id')
                    ->label('Akun Akumulasi Penyusutan')
                    ->relationship('accumulatedAccount', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Account $record): string => $record->code.' - '.$record->name)
                    ->searchable()
                    ->preload()
                    ->helperText('Wajib diisi supaya penyusutan bisa dibukukan.'),
                Select::make('expense_account_id')
                    ->label('Akun Beban Penyusutan')
                    ->relationship('expenseAccount', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Account $record): string => $record->code.' - '.$record->name)
                    ->searchable()
                    ->preload()
                    ->helperText('Wajib diisi supaya penyusutan bisa dibukukan.'),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        FixedAsset::STATUS_ACTIVE => 'Aktif',
                        FixedAsset::STATUS_INACTIVE => 'Nonaktif',
                    ])
                    ->required()
                    ->default(FixedAsset::STATUS_ACTIVE),
                TextInput::make('notes')
                    ->label('Catatan')
                    ->maxLength(255),
            ]);
    }
}
