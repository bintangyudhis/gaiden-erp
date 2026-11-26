<?php

namespace App\Filament\Resources\LeadActivities;

use App\Filament\Concerns\AuthorizesCrm;
use App\Filament\Resources\LeadActivities\Pages\CreateLeadActivity;
use App\Filament\Resources\LeadActivities\Pages\EditLeadActivity;
use App\Filament\Resources\LeadActivities\Pages\ListLeadActivities;
use App\Filament\Resources\LeadActivities\Schemas\LeadActivityForm;
use App\Filament\Resources\LeadActivities\Tables\LeadActivitiesTable;
use App\Models\LeadActivity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class LeadActivityResource extends Resource
{
    use AuthorizesCrm;

    protected static ?string $model = LeadActivity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?int $navigationSort = 71;

    protected static ?string $modelLabel = 'Tindak Lanjut';

    protected static ?string $pluralModelLabel = 'Tindak Lanjut';

    public static function form(Schema $schema): Schema
    {
        return LeadActivityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeadActivitiesTable::configure($table);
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
            'index' => ListLeadActivities::route('/'),
            'create' => CreateLeadActivity::route('/create'),
            'edit' => EditLeadActivity::route('/{record}/edit'),
        ];
    }
}
