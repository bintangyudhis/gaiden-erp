<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Models\Lead;
use App\Services\LeadService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('company')
                    ->label('Perusahaan')
                    ->searchable(),
                TextColumn::make('stage.name')
                    ->label('Tahap')
                    ->badge()
                    ->color(fn (Lead $record): string => $record->stage?->color ?? 'gray'),
                TextColumn::make('estimated_value')
                    ->label('Nilai Estimasi')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('probability')
                    ->label('Probabilitas')
                    ->suffix('%')
                    ->sortable(),
                TextColumn::make('expected_close_date')
                    ->label('Perkiraan Tutup')
                    ->date()
                    ->sortable(),
                TextColumn::make('assignedTo.name')
                    ->label('Penanggung Jawab')
                    ->searchable(),
                TextColumn::make('contact.code')
                    ->label('Pelanggan')
                    ->placeholder('Belum dikonversi'),
            ])
            ->filters([
                SelectFilter::make('lead_stage_id')
                    ->label('Tahap')
                    ->relationship('stage', 'name'),
                SelectFilter::make('source')
                    ->label('Sumber')
                    ->options(array_combine(Lead::SOURCES, Lead::SOURCES)),
            ])
            ->recordActions([
                Action::make('konversi')
                    ->label('Konversi ke Pelanggan')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Lead $record): bool => ! $record->isConverted() && ! $record->isLost() && (auth()->user()?->can('konversi lead') ?? false))
                    ->action(fn (Lead $record): mixed => app(LeadService::class)->convert($record, auth()->id())),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
