<?php

namespace App\Filament\Resources\JournalEntries\Tables;

use App\Models\JournalEntry;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class JournalEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Keterangan')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('total_debit')
                    ->label('Total Debit')
                    ->money('IDR')
                    ->getStateUsing(fn (JournalEntry $record): float => $record->totalDebit()),
                TextColumn::make('total_credit')
                    ->label('Total Kredit')
                    ->money('IDR')
                    ->getStateUsing(fn (JournalEntry $record): float => $record->totalCredit()),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'gray' => JournalEntry::STATUS_DRAFT,
                        'success' => JournalEntry::STATUS_POSTED,
                        'danger' => JournalEntry::STATUS_CANCELLED,
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        JournalEntry::STATUS_DRAFT => 'Draft',
                        JournalEntry::STATUS_POSTED => 'Diposting',
                        JournalEntry::STATUS_CANCELLED => 'Dibatalkan',
                        default => $state,
                    }),
                TextColumn::make('postedBy.name')
                    ->label('Diposting Oleh')
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        JournalEntry::STATUS_DRAFT => 'Draft',
                        JournalEntry::STATUS_POSTED => 'Diposting',
                        JournalEntry::STATUS_CANCELLED => 'Dibatalkan',
                    ]),
            ])
            ->recordActions([
                Action::make('posting')
                    ->label('Posting')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (JournalEntry $record): bool => $record->status === JournalEntry::STATUS_DRAFT && (auth()->user()?->can('posting jurnal') ?? false))
                    ->action(fn (JournalEntry $record): mixed => $record->post()),
                Action::make('batalkan')
                    ->label('Batalkan')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (JournalEntry $record): bool => $record->status === JournalEntry::STATUS_DRAFT && (auth()->user()?->can('ubah akuntansi') ?? false))
                    ->action(fn (JournalEntry $record): mixed => $record->cancel()),
                EditAction::make()
                    ->visible(fn (JournalEntry $record): bool => $record->status === JournalEntry::STATUS_DRAFT),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
