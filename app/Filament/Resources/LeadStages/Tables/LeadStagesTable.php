<?php

namespace App\Filament\Resources\LeadStages\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LeadStagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Tahap')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('color')
                    ->label('Warna')
                    ->badge()
                    ->color(fn ($record): string => $record->color),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),
                IconColumn::make('is_won')
                    ->label('Menang')
                    ->boolean(),
                IconColumn::make('is_lost')
                    ->label('Kalah')
                    ->boolean(),
                IconColumn::make('is_default')
                    ->label('Bawaan')
                    ->boolean(),
            ])
            ->defaultSort('sort_order')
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
