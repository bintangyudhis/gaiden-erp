<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Models\Lead;
use App\Models\LeadStage;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class LeadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(120),
                TextInput::make('company')
                    ->label('Perusahaan')
                    ->maxLength(120),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(120),
                TextInput::make('phone')
                    ->label('Telepon')
                    ->tel()
                    ->maxLength(30),
                Select::make('source')
                    ->label('Sumber')
                    ->options(array_combine(Lead::SOURCES, Lead::SOURCES)),
                TextInput::make('estimated_value')
                    ->label('Nilai Estimasi (Rp)')
                    ->numeric()
                    ->default(0)
                    ->minValue(0),
                TextInput::make('probability')
                    ->label('Probabilitas (%)')
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->maxValue(100),
                DatePicker::make('expected_close_date')
                    ->label('Perkiraan Penutupan'),
                Select::make('lead_stage_id')
                    ->label('Tahap')
                    ->relationship('stage', 'name')
                    ->getOptionLabelFromRecordUsing(fn (LeadStage $record): string => $record->name)
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live(),
                Select::make('assigned_to_id')
                    ->label('Penanggung Jawab')
                    ->relationship('assignedTo', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('lost_reason_id')
                    ->label('Alasan Kalah')
                    ->relationship('lostReason', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn (Get $get): bool => (bool) LeadStage::find($get('lead_stage_id'))?->is_lost)
                    ->required(fn (Get $get): bool => (bool) LeadStage::find($get('lead_stage_id'))?->is_lost),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->columnSpanFull(),
            ]);
    }
}
