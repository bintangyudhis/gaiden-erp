<?php

namespace App\Filament\Resources\FixedAssets\Tables;

use App\Models\FixedAsset;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use LogicException;

class FixedAssetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Aset')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->getStateUsing(fn (FixedAsset $record): string => FixedAsset::CATEGORIES[$record->category] ?? $record->category),
                TextColumn::make('acquisition_date')
                    ->label('Tanggal Perolehan')
                    ->date()
                    ->sortable(),
                TextColumn::make('acquisition_cost')
                    ->label('Harga Perolehan')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('akumulasi')
                    ->label('Akumulasi Penyusutan')
                    ->numeric()
                    ->getStateUsing(fn (FixedAsset $record): float => $record->accumulatedDepreciation()),
                TextColumn::make('nilai_buku')
                    ->label('Nilai Buku')
                    ->numeric()
                    ->getStateUsing(fn (FixedAsset $record): float => $record->bookValue()),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'success' => 'Aktif',
                        'gray' => 'Nonaktif',
                    ])
                    ->getStateUsing(fn (FixedAsset $record): string => $record->status === FixedAsset::STATUS_ACTIVE ? 'Aktif' : 'Nonaktif'),
                TextColumn::make('last_depreciation_date')
                    ->label('Penyusutan Terakhir')
                    ->date()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(FixedAsset::CATEGORIES),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        FixedAsset::STATUS_ACTIVE => 'Aktif',
                        FixedAsset::STATUS_INACTIVE => 'Nonaktif',
                    ]),
            ])
            ->recordActions([
                Action::make('depreciate')
                    ->label('Bukukan Penyusutan')
                    ->icon('heroicon-o-calculator')
                    ->visible(fn (FixedAsset $record): bool => $record->status === FixedAsset::STATUS_ACTIVE && $record->pendingDepreciationMonths() > 0)
                    ->requiresConfirmation()
                    ->modalDescription('Jurnal penyusutan untuk bulan yang belum dibukukan akan dibuat dan langsung diposting.')
                    ->action(function (FixedAsset $record): void {
                        try {
                            $depreciation = $record->depreciate(auth()->user());

                            Notification::make()
                                ->title($depreciation
                                    ? 'Penyusutan dibukukan: '.number_format($depreciation->amount, 2, ',', '.').' untuk '.$depreciation->months.' bulan.'
                                    : 'Tidak ada penyusutan yang perlu dibukukan.')
                                ->success()
                                ->send();
                        } catch (LogicException $exception) {
                            Notification::make()
                                ->title('Penyusutan gagal dibukukan')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
