<?php

namespace App\Filament\Resources\ApiTokens\Tables;

use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ApiTokensTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Token')
                    ->searchable(),
                TextColumn::make('tokenable.name')
                    ->label('Pengguna'),
                TextColumn::make('abilities')
                    ->label('Kemampuan')
                    ->formatStateUsing(fn ($state) => is_array($state) ? implode(', ', $state) : (string) $state),
                TextColumn::make('last_used_at')
                    ->label('Terakhir Dipakai')
                    ->dateTime()
                    ->placeholder('Belum pernah dipakai')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->label('Cabut')
                    ->modalHeading('Cabut token API?')
                    ->modalDescription('Website yang memakai token ini tidak bisa lagi memanggil API. Tindakan ini tidak bisa dibatalkan.'),
            ]);
    }
}
