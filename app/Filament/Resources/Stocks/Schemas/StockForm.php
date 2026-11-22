<?php

namespace App\Filament\Resources\Stocks\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StockForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->label('Produk')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabledOn('edit'),
                Select::make('warehouse_id')
                    ->label('Gudang')
                    ->relationship('warehouse', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabledOn('edit'),
                TextInput::make('quantity')
                    ->label('Stok Awal')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->minValue(0)
                    ->disabledOn('edit')
                    ->helperText('Stok setelah ini hanya berubah lewat penerimaan, penjualan, retur, transfer, dan opname.'),
                TextInput::make('min_quantity')
                    ->label('Stok Minimum')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->minValue(0)
                    ->helperText('Bila stok turun sampai batas ini, produk ditandai menipis di tabel dan dasbor.'),
            ]);
    }
}
