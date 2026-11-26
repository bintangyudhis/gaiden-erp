<?php

namespace App\Filament\Resources\LostReasons;

use App\Filament\Concerns\AuthorizesCrm;
use App\Filament\Resources\LostReasons\Pages\CreateLostReason;
use App\Filament\Resources\LostReasons\Pages\EditLostReason;
use App\Filament\Resources\LostReasons\Pages\ListLostReasons;
use App\Filament\Resources\LostReasons\Schemas\LostReasonForm;
use App\Filament\Resources\LostReasons\Tables\LostReasonsTable;
use App\Models\LostReason;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class LostReasonResource extends Resource
{
    use AuthorizesCrm;

    protected static ?string $model = LostReason::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedXCircle;

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?int $navigationSort = 73;

    protected static ?string $modelLabel = 'Alasan Kalah';

    protected static ?string $pluralModelLabel = 'Alasan Kalah';

    public static function form(Schema $schema): Schema
    {
        return LostReasonForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LostReasonsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLostReasons::route('/'),
            'create' => CreateLostReason::route('/create'),
            'edit' => EditLostReason::route('/{record}/edit'),
        ];
    }
}
