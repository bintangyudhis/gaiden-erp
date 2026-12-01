<?php

namespace App\Filament\Resources\BillOfMaterials\Tables;

use App\Models\BillOfMaterial;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BillOfMaterialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama BOM')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Produk Jadi')
                    ->searchable(),
                TextColumn::make('product.sku')
                    ->label('SKU')
                    ->searchable(),
                TextColumn::make('output_quantity')
                    ->label('Hasil per Produksi')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('items_count')
                    ->label('Jumlah Bahan')
                    ->counts('items')
                    ->numeric(),
                TextColumn::make('biaya_bahan')
                    ->label('Perkiraan Biaya Bahan')
                    ->numeric()
                    ->getStateUsing(fn (BillOfMaterial $record): float => $record->materialCost()),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Terakhir Diubah')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
