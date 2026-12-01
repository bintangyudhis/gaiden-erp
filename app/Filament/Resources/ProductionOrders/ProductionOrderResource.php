<?php

namespace App\Filament\Resources\ProductionOrders;

use App\Filament\Concerns\AuthorizesProduction;
use App\Filament\Resources\ProductionOrders\Pages\CreateProductionOrder;
use App\Filament\Resources\ProductionOrders\Pages\EditProductionOrder;
use App\Filament\Resources\ProductionOrders\Pages\ListProductionOrders;
use App\Filament\Resources\ProductionOrders\Schemas\ProductionOrderForm;
use App\Filament\Resources\ProductionOrders\Tables\ProductionOrdersTable;
use App\Models\ProductionOrder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ProductionOrderResource extends Resource
{
    use AuthorizesProduction;

    protected static ?string $model = ProductionOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Produksi';

    protected static ?int $navigationSort = 81;

    protected static ?string $modelLabel = 'Perintah Produksi';

    protected static ?string $pluralModelLabel = 'Perintah Produksi';

    public static function form(Schema $schema): Schema
    {
        return ProductionOrderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductionOrdersTable::configure($table);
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
            'index' => ListProductionOrders::route('/'),
            'create' => CreateProductionOrder::route('/create'),
            'edit' => EditProductionOrder::route('/{record}/edit'),
        ];
    }

    /** Perintah yang sudah selesai atau dibatalkan terkunci, stoknya sudah bergerak. */
    public static function canEdit(Model $record): bool
    {
        return ! $record->isDecided() && (auth()->user()?->can('ubah produksi') ?? false);
    }

    public static function canDelete(Model $record): bool
    {
        return ! $record->isDecided() && (auth()->user()?->can('hapus produksi') ?? false);
    }
}
