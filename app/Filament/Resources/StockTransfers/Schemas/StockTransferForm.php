<?php

namespace App\Filament\Resources\StockTransfers\Schemas;

use App\Models\StockTransfer;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StockTransferForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->label('Nomor')
                    ->disabled()
                    ->dehydrated(false)
                    ->placeholder('Otomatis'),
                Select::make('from_warehouse_id')
                    ->label('Gudang Asal')
                    ->relationship('fromWarehouse', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('to_warehouse_id')
                    ->label('Gudang Tujuan')
                    ->relationship('toWarehouse', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('branch_id')
                    ->label('Cabang')
                    ->relationship('branch', 'name')
                    ->searchable()
                    ->preload(),
                DatePicker::make('date')
                    ->label('Tanggal')
                    ->required()
                    ->default(today()),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        StockTransfer::STATUS_DRAFT => 'Draft',
                        StockTransfer::STATUS_COMPLETED => 'Selesai',
                        StockTransfer::STATUS_CANCELLED => 'Dibatalkan',
                    ])
                    ->required()
                    ->default(StockTransfer::STATUS_DRAFT),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->columnSpanFull(),
                Repeater::make('items')
                    ->label('Item')
                    ->relationship()
                    ->schema([
                        Select::make('product_id')
                            ->label('Produk')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('qty')
                            ->label('Qty')
                            ->numeric()
                            ->required()
                            ->default(1)
                            ->minValue(0.01),
                    ])
                    ->columns(2)
                    ->defaultItems(1)
                    ->addActionLabel('Tambah Item')
                    ->columnSpanFull(),
            ]);
    }
}
