<?php

namespace App\Filament\Resources\SalesReturns\Tables;

use App\Models\SalesReturn;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SalesReturnsTable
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
                        'success' => 'disetujui',
                        'danger' => 'ditolak',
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
                        'disetujui' => 'Disetujui',
                        'ditolak' => 'Ditolak',
                    ]),
            ])
            ->recordActions([
                Action::make('setujui')
                    ->label('Setujui Retur')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (SalesReturn $record): bool => ! $record->isDecided() && (auth()->user()?->can('setujui penawaran') ?? false))
                    ->action(fn (SalesReturn $record): mixed => $record->approve()),
                Action::make('tolak')
                    ->label('Tolak Retur')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (SalesReturn $record): bool => ! $record->isDecided() && (auth()->user()?->can('setujui penawaran') ?? false))
                    ->action(fn (SalesReturn $record): mixed => $record->reject()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
