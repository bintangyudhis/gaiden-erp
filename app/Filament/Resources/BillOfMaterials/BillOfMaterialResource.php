<?php

namespace App\Filament\Resources\BillOfMaterials;

use App\Filament\Concerns\AuthorizesProduction;
use App\Filament\Resources\BillOfMaterials\Pages\CreateBillOfMaterial;
use App\Filament\Resources\BillOfMaterials\Pages\EditBillOfMaterial;
use App\Filament\Resources\BillOfMaterials\Pages\ListBillOfMaterials;
use App\Filament\Resources\BillOfMaterials\Schemas\BillOfMaterialForm;
use App\Filament\Resources\BillOfMaterials\Tables\BillOfMaterialsTable;
use App\Models\BillOfMaterial;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BillOfMaterialResource extends Resource
{
    use AuthorizesProduction;

    protected static ?string $model = BillOfMaterial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Produksi';

    protected static ?int $navigationSort = 80;

    protected static ?string $modelLabel = 'BOM';

    protected static ?string $pluralModelLabel = 'Bill of Material';

    public static function form(Schema $schema): Schema
    {
        return BillOfMaterialForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BillOfMaterialsTable::configure($table);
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
            'index' => ListBillOfMaterials::route('/'),
            'create' => CreateBillOfMaterial::route('/create'),
            'edit' => EditBillOfMaterial::route('/{record}/edit'),
        ];
    }
}
