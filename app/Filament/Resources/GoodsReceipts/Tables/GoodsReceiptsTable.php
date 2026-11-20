<?php

namespace App\Filament\Resources\GoodsReceipts\Tables;

use App\Models\GoodsReceipt;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GoodsReceiptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('purchaseOrder.number')
                    ->label('Purchase Order')
                    ->searchable(),
                TextColumn::make('contact.name')
                    ->label('Pemasok')
                    ->searchable(),
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Total')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'gray' => 'draft',
                        'success' => 'diterima',
                        'danger' => 'dibatalkan',
                    ]),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'diterima' => 'Diterima',
                        'dibatalkan' => 'Dibatalkan',
                    ]),
            ])
            ->recordActions([
                Action::make('terima')
                    ->label('Tandai Diterima')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (GoodsReceipt $record): bool => $record->status === GoodsReceipt::STATUS_DRAFT && (auth()->user()?->can('kelola penerimaan barang') ?? false))
                    ->action(fn (GoodsReceipt $record): mixed => $record->receive()),
                Action::make('batalkan')
                    ->label('Batalkan')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (GoodsReceipt $record): bool => $record->status === GoodsReceipt::STATUS_DRAFT && (auth()->user()?->can('kelola penerimaan barang') ?? false))
                    ->action(fn (GoodsReceipt $record): mixed => $record->cancel()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
