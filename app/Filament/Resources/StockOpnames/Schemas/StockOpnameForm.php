<?php

namespace App\Filament\Resources\StockOpnames\Schemas;

use App\Models\Stock;
use App\Models\StockOpname;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class StockOpnameForm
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
                Select::make('warehouse_id')
                    ->label('Gudang')
                    ->relationship('warehouse', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('branch_id')
                    ->label('Cabang')
                    ->relationship('branch', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('counted_by_id')
                    ->label('Dihitung Oleh')
                    ->relationship('countedBy', 'name')
                    ->searchable()
                    ->preload(),
                DatePicker::make('date')
                    ->label('Tanggal')
                    ->required()
                    ->default(today()),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        StockOpname::STATUS_DRAFT => 'Draft',
                        StockOpname::STATUS_COMPLETED => 'Selesai',
                        StockOpname::STATUS_CANCELLED => 'Dibatalkan',
                    ])
                    ->required()
                    ->default(StockOpname::STATUS_DRAFT),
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
                            ->required()
                            ->afterStateUpdated(function (Set $set, Get $get): void {
                                $warehouseId = $get('../../warehouse_id');
                                $productId = $get('product_id');

                                $systemQty = 0;

                                if ($warehouseId && $productId) {
                                    $systemQty = (float) (Stock::where('product_id', $productId)
                                        ->where('warehouse_id', $warehouseId)
                                        ->first()?->quantity ?? 0);
                                }

                                $set('system_qty', $systemQty);
                                self::recalculateDifference($set, $get);
                            }),
                        TextInput::make('system_qty')
                            ->label('Stok Sistem')
                            ->numeric()
                            ->disabled()
                            ->dehydrated()
                            ->default(0)
                            ->helperText('Terisi otomatis dari stok gudang saat produk dipilih.'),
                        TextInput::make('counted_qty')
                            ->label('Hasil Hitung')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->minValue(0)
                            ->afterStateUpdated(fn (Set $set, Get $get): mixed => self::recalculateDifference($set, $get)),
                        TextInput::make('difference')
                            ->label('Selisih')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->default(0)
                            ->helperText('Hasil hitung dikurangi stok sistem.'),
                    ])
                    ->columns(4)
                    ->defaultItems(1)
                    ->addActionLabel('Tambah Item')
                    ->columnSpanFull(),
            ]);
    }

    public static function recalculateDifference(Set $set, Get $get): void
    {
        $set('difference', round(
            (float) $get('counted_qty') - (float) $get('system_qty'),
            2,
        ));
    }
}
