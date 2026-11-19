<?php

namespace App\Filament\Resources\Quotations\Tables;

use App\Models\Quotation;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class QuotationsTable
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
                    ->label('Pelanggan')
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
                        'info' => 'dikirim',
                        'success' => 'disetujui',
                        'danger' => 'ditolak',
                        'warning' => 'kedaluwarsa',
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
                        'kedaluwarsa' => 'Kedaluwarsa',
                    ]),
            ])
            ->recordActions([
                Action::make('setujui')
                    ->label('Setujui dan Buat Sales Order')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Quotation $record): bool => ! $record->isDecided() && (auth()->user()?->can('setujui penawaran') ?? false))
                    ->action(fn (Quotation $record): mixed => $record->approve()),
                Action::make('tolak')
                    ->label('Tolak')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Quotation $record): bool => ! $record->isDecided() && (auth()->user()?->can('setujui penawaran') ?? false))
                    ->action(fn (Quotation $record): mixed => $record->reject()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
