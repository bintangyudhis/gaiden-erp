<?php

namespace App\Filament\Resources\LeadActivities\Tables;

use App\Models\LeadActivity;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LeadActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('lead.name')
                    ->label('Lead')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        LeadActivity::TYPE_CALL => 'Telepon',
                        LeadActivity::TYPE_EMAIL => 'Email',
                        LeadActivity::TYPE_MEETING => 'Pertemuan',
                        LeadActivity::TYPE_WHATSAPP => 'WhatsApp',
                        LeadActivity::TYPE_NOTE => 'Catatan',
                        default => $state,
                    }),
                TextColumn::make('subject')
                    ->label('Perihal')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('due_date')
                    ->label('Tenggat')
                    ->date()
                    ->sortable(),
                TextColumn::make('completed_at')
                    ->label('Selesai')
                    ->dateTime()
                    ->placeholder('Belum selesai'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options([
                        LeadActivity::TYPE_CALL => 'Telepon',
                        LeadActivity::TYPE_EMAIL => 'Email',
                        LeadActivity::TYPE_MEETING => 'Pertemuan',
                        LeadActivity::TYPE_WHATSAPP => 'WhatsApp',
                        LeadActivity::TYPE_NOTE => 'Catatan',
                    ]),
            ])
            ->recordActions([
                Action::make('selesai')
                    ->label('Tandai Selesai')
                    ->color('success')
                    ->visible(fn (LeadActivity $record): bool => ! $record->isCompleted() && (auth()->user()?->can('ubah crm') ?? false))
                    ->action(fn (LeadActivity $record): mixed => $record->complete()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
