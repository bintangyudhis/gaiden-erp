<?php

namespace App\Filament\Resources\ProductionOrders\Tables;

use App\Models\ProductionOrder;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use LogicException;

class ProductionOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Produk Jadi')
                    ->searchable(),
                TextColumn::make('warehouse.name')
                    ->label('Gudang')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label('Jumlah')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'gray' => 'Draft',
                        'warning' => 'Berlangsung',
                        'success' => 'Selesai',
                        'danger' => 'Dibatalkan',
                    ])
                    ->getStateUsing(fn (ProductionOrder $record): string => $record->statusLabel()),
                TextColumn::make('finished_at')
                    ->label('Selesai Pada')
                    ->dateTime()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        ProductionOrder::STATUS_DRAFT => 'Draft',
                        ProductionOrder::STATUS_IN_PROGRESS => 'Berlangsung',
                        ProductionOrder::STATUS_FINISHED => 'Selesai',
                        ProductionOrder::STATUS_CANCELLED => 'Dibatalkan',
                    ]),
                SelectFilter::make('warehouse_id')
                    ->label('Gudang')
                    ->relationship('warehouse', 'name'),
            ])
            ->recordActions([
                Action::make('start')
                    ->label('Mulai')
                    ->icon('heroicon-o-play')
                    ->visible(fn (ProductionOrder $record): bool => $record->status === ProductionOrder::STATUS_DRAFT
                        && (auth()->user()?->can('selesaikan produksi') ?? false))
                    ->requiresConfirmation()
                    ->action(fn (ProductionOrder $record) => self::jalankan(fn () => $record->start(), 'Produksi dimulai.')),
                Action::make('complete')
                    ->label('Selesaikan')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (ProductionOrder $record): bool => in_array($record->status, [ProductionOrder::STATUS_DRAFT, ProductionOrder::STATUS_IN_PROGRESS], true)
                        && (auth()->user()?->can('selesaikan produksi') ?? false))
                    ->requiresConfirmation()
                    ->modalDescription('Bahan akan dikeluarkan dari stok gudang dan produk jadi akan dimasukkan. Tindakan ini tidak bisa dibatalkan.')
                    ->action(fn (ProductionOrder $record) => self::jalankan(fn () => $record->complete(), 'Produksi selesai, stok bahan keluar dan produk jadi masuk.')),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (ProductionOrder $record): bool => ! $record->isDecided()
                        && (auth()->user()?->can('ubah produksi') ?? false))
                    ->requiresConfirmation()
                    ->action(fn (ProductionOrder $record) => self::jalankan(fn () => $record->cancel(), 'Perintah produksi dibatalkan.')),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** Jalankan aksi status dan ubah kegagalan aturan model menjadi notifikasi. */
    private static function jalankan(callable $aksi, string $pesanSukses): void
    {
        try {
            $aksi();

            Notification::make()
                ->title($pesanSukses)
                ->success()
                ->send();
        } catch (LogicException $exception) {
            Notification::make()
                ->title('Aksi gagal')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }
}
