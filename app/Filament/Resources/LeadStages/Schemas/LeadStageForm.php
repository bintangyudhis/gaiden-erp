<?php

namespace App\Filament\Resources\LeadStages\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LeadStageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Tahap')
                    ->required()
                    ->maxLength(60),
                Select::make('color')
                    ->label('Warna')
                    ->options([
                        'gray' => 'Abu-abu',
                        'info' => 'Biru',
                        'warning' => 'Kuning',
                        'primary' => 'Ungu',
                        'success' => 'Hijau',
                        'danger' => 'Merah',
                    ])
                    ->required()
                    ->default('gray'),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0)
                    ->minValue(0),
                Toggle::make('is_won')
                    ->label('Tahap Menang'),
                Toggle::make('is_lost')
                    ->label('Tahap Kalah'),
                Toggle::make('is_default')
                    ->label('Tahap Bawaan untuk Lead Baru'),
            ]);
    }
}
