<?php

namespace App\Filament\Resources\LeadStages;

use App\Filament\Concerns\AuthorizesCrm;
use App\Filament\Resources\LeadStages\Pages\CreateLeadStage;
use App\Filament\Resources\LeadStages\Pages\EditLeadStage;
use App\Filament\Resources\LeadStages\Pages\ListLeadStages;
use App\Filament\Resources\LeadStages\Schemas\LeadStageForm;
use App\Filament\Resources\LeadStages\Tables\LeadStagesTable;
use App\Models\LeadStage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class LeadStageResource extends Resource
{
    use AuthorizesCrm;

    protected static ?string $model = LeadStage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?int $navigationSort = 72;

    protected static ?string $modelLabel = 'Tahap Lead';

    protected static ?string $pluralModelLabel = 'Tahap Lead';

    public static function form(Schema $schema): Schema
    {
        return LeadStageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeadStagesTable::configure($table);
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
            'index' => ListLeadStages::route('/'),
            'create' => CreateLeadStage::route('/create'),
            'edit' => EditLeadStage::route('/{record}/edit'),
        ];
    }
}
