<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Models\ActivityLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->placeholder('Sistem')
                    ->searchable(),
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
                    ->label('Nama Data')
                    ->searchable(),
                TextColumn::make('ip_address')
                    ->label('Alamat IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('Aksi')
                    ->options([
                        ActivityLog::ACTION_CREATED => 'Dibuat',
                        ActivityLog::ACTION_UPDATED => 'Diubah',
                        ActivityLog::ACTION_DELETED => 'Dihapus',
                    ]),
                SelectFilter::make('subject_type')
                    ->label('Jenis Data')
                    ->options([
                        'App\\Models\\Branch' => 'Cabang',
                        'App\\Models\\Warehouse' => 'Gudang',
                        'App\\Models\\Unit' => 'Satuan',
                        'App\\Models\\ProductCategory' => 'Kategori Produk',
                        'App\\Models\\Product' => 'Produk',
                        'App\\Models\\Contact' => 'Kontak',
                    ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
