<?php

namespace App\Filament\Widgets;

use App\Models\ActivityLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class AktivitasTerbaruWidget extends TableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->query(ActivityLog::query()->latest()->limit(10))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->placeholder('Sistem'),
                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        ActivityLog::ACTION_CREATED => 'success',
                        ActivityLog::ACTION_UPDATED => 'warning',
                        ActivityLog::ACTION_DELETED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('subject_type')
                    ->label('Data')
                    ->formatStateUsing(fn (string $state): string => class_basename($state)),
                TextColumn::make('subject_label')
                    ->label('Nama Data'),
            ]);
    }
}
