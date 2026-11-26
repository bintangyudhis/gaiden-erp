<?php

namespace App\Filament\Resources\LeadActivities\Schemas;

use App\Models\LeadActivity;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LeadActivityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('lead_id')
                    ->label('Lead')
                    ->relationship('lead', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => $record->name.($record->company ? ' — '.$record->company : ''))
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('type')
                    ->label('Jenis')
                    ->options([
                        LeadActivity::TYPE_CALL => 'Telepon',
                        LeadActivity::TYPE_EMAIL => 'Email',
                        LeadActivity::TYPE_MEETING => 'Pertemuan',
                        LeadActivity::TYPE_WHATSAPP => 'WhatsApp',
                        LeadActivity::TYPE_NOTE => 'Catatan',
                    ])
                    ->required()
                    ->default(LeadActivity::TYPE_CALL),
                TextInput::make('subject')
                    ->label('Perihal')
                    ->required()
                    ->maxLength(150)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label('Keterangan')
                    ->columnSpanFull(),
                DatePicker::make('due_date')
                    ->label('Tenggat'),
            ]);
    }
}
