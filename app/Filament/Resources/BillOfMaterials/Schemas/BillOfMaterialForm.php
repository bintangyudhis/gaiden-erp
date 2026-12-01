<?php

namespace App\Filament\Resources\BillOfMaterials\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BillOfMaterialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama BOM')
                    ->required()
                    ->maxLength(255),
                Select::make('product_id')
                    ->label('Produk Jadi')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->disabledOn('edit')
                    ->helperText('Satu produk jadi punya satu resep BOM.'),
                TextInput::make('output_quantity')
                    ->label('Hasil per Produksi')
                    ->numeric()
                    ->required()
                    ->default(1)
                    ->minValue(0.01)
                    ->helperText('Jumlah produk jadi yang dihasilkan dari bahan di bawah ini.'),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
                TextInput::make('notes')
                    ->label('Catatan')
                    ->maxLength(255),
                Repeater::make('items')
                    ->label('Bahan dan Komponen')
                    ->relationship()
                    ->schema([
                        Select::make('product_id')
                            ->label('Bahan')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->distinct(),
                        TextInput::make('quantity')
                            ->label('Jumlah')
                            ->numeric()
                            ->required()
                            ->minValue(0.01),
                        TextInput::make('notes')
                            ->label('Catatan')
                            ->maxLength(255),
                    ])
                    ->columns(3)
                    ->defaultItems(1)
                    ->addActionLabel('Tambah bahan')
                    ->columnSpanFull(),
            ]);
    }
}
