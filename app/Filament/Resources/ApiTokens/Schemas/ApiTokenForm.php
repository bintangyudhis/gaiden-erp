<?php

namespace App\Filament\Resources\ApiTokens\Schemas;

use App\Models\User;
use App\Support\ApiTokenAbilities;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ApiTokenForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('pengguna_id')
                    ->label('Pengguna')
                    ->options(User::query()->orderBy('name')->pluck('name', 'id'))
                    ->default(fn () => auth()->id())
                    ->required(),
                TextInput::make('name')
                    ->label('Nama Token')
                    ->placeholder('mis. Toko Online')
                    ->required()
                    ->maxLength(100),
                CheckboxList::make('abilities')
                    ->label('Kemampuan')
                    ->options(ApiTokenAbilities::labels())
                    ->required()
                    ->columns(2),
            ]);
    }
}
