<?php

namespace App\Filament\Resources\PurchaseOrders\Tables;

use App\Models\PurchaseOrder;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PurchaseOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('contact.name')
                    ->label('Pemasok')
                    ->searchable(),
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                TextColumn::make('expected_date')
                    ->label('Perkiraan Datang')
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
                        'info' => 'dikirim',
                        'success' => 'disetujui',
                        'danger' => 'ditolak',
                        'warning' => 'dibatalkan',
                        'primary' => 'selesai',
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
                        'dikirim' => 'Dikirim',
                        'disetujui' => 'Disetujui',
                        'ditolak' => 'Ditolak',
                        'dibatalkan' => 'Dibatalkan',
                        'selesai' => 'Selesai',
                    ]),
            ])
            ->recordActions([
                Action::make('setujui')
                    ->label('Setujui dan Buat Penerimaan')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (PurchaseOrder $record): bool => ! $record->isDecided() && $record->status !== PurchaseOrder::STATUS_APPROVED && $record->status !== PurchaseOrder::STATUS_REJECTED && (auth()->user()?->can('setujui purchase order') ?? false))
                    ->action(fn (PurchaseOrder $record): mixed => $record->approve()),
                Action::make('tolak')
                    ->label('Tolak')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (PurchaseOrder $record): bool => in_array($record->status, [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_SENT], true) && (auth()->user()?->can('setujui purchase order') ?? false))
                    ->action(fn (PurchaseOrder $record): mixed => $record->reject()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
