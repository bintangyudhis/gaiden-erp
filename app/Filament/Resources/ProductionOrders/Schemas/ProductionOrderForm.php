<?php

namespace App\Filament\Resources\ProductionOrders\Schemas;

use App\Models\BillOfMaterial;
use App\Models\ProductionOrder;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProductionOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->label('Nomor')
                    ->disabled()
                    ->dehydrated(false)
                    ->visibleOn('edit'),
                Select::make('bill_of_material_id')
                    ->label('BOM')
                    ->options(fn (): array => BillOfMaterial::query()
                        ->where('is_active', true)
                        ->with('product')
                        ->get()
                        ->mapWithKeys(fn (BillOfMaterial $bom): array => [$bom->id => $bom->name.' ('.$bom->product->name.')'])
                        ->all())
                    ->searchable()
                    ->required()
                    ->disabledOn('edit')
                    ->helperText('Produk jadi mengikuti BOM yang dipilih dan kebutuhan bahan disalin otomatis dari BOM.'),
                Select::make('warehouse_id')
                    ->label('Gudang Produksi')
                    ->relationship('warehouse', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabledOn('edit'),
                DatePicker::make('date')
                    ->label('Tanggal')
                    ->required()
                    ->native(false)
                    ->default(today()),
                TextInput::make('quantity')
                    ->label('Jumlah Produksi')
                    ->numeric()
                    ->required()
                    ->minValue(0.01)
                    ->disabled(fn (?ProductionOrder $record): bool => $record !== null && $record->status !== ProductionOrder::STATUS_DRAFT)
                    ->helperText('Selama masih draft, mengubah jumlah akan menghitung ulang kebutuhan bahan dari BOM.'),
                TextInput::make('notes')
                    ->label('Catatan')
                    ->maxLength(255),
                Repeater::make('items')
                    ->label('Kebutuhan Bahan')
                    ->relationship()
                    ->schema([
                        Select::make('product_id')
                            ->label('Bahan')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('quantity')
                            ->label('Jumlah Dibutuhkan')
                            ->numeric(),
                    ])
                    ->columns(2)
                    ->disabled()
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->visibleOn('edit')
                    ->columnSpanFull(),
            ]);
    }
}
