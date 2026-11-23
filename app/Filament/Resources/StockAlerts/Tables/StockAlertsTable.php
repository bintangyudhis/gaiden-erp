<?php

namespace App\Filament\Resources\StockAlerts\Tables;

use App\Filament\Resources\StockAlerts\StockAlertResource;
use App\Models\Stock;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockAlertsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable(),
                TextColumn::make('product.sku')
                    ->label('SKU')
                    ->searchable(),
                TextColumn::make('warehouse.name')
                    ->label('Gudang')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label('Stok')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('min_quantity')
                    ->label('Batas Minimum')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Stock $record): string => $record->isNegative() ? 'minus' : 'menipis')
                    ->colors([
                        'danger' => 'minus',
                        'warning' => 'menipis',
                    ])
                    ->formatStateUsing(fn (string $state): string => $state === 'minus' ? 'Minus' : 'Menipis'),
                TextColumn::make('updated_at')
                    ->label('Terakhir Berubah')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('warehouse_id')
                    ->label('Gudang')
                    ->relationship('warehouse', 'name'),
            ])
            ->recordActions([
                Action::make('buat_opname')
                    ->label('Buat Opname')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Stock $record): bool => auth()->user()?->can('kelola opname stok') ?? false)
                    ->action(fn (Stock $record): mixed => StockAlertResource::buatOpnameDariStok($record)),
            ])
            ->defaultSort('quantity', 'asc');
    }
}
