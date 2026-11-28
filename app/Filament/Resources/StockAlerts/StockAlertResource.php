<?php

namespace App\Filament\Resources\StockAlerts;

use App\Filament\Concerns\AuthorizesInventory;
use App\Filament\Resources\StockAlerts\Pages\ListStockAlerts;
use App\Filament\Resources\StockAlerts\Tables\StockAlertsTable;
use App\Models\Stock;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class StockAlertResource extends Resource
{
    use AuthorizesInventory;

    protected static ?string $model = Stock::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Inventaris';

    protected static ?int $navigationSort = 55;

    protected static ?string $modelLabel = 'Peringatan Stok';

    protected static ?string $pluralModelLabel = 'Peringatan Stok';

    /** Hanya stok yang sudah sampai atau di bawah batas minimum yang tampil. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereColumn('quantity', '<=', 'min_quantity');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return StockAlertsTable::configure($table);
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
            'index' => ListStockAlerts::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /**
     * Buat draf opname untuk satu baris stok, supaya selisihnya bisa
     * dihitung dan dikoreksi tanpa pindah menu.
     */
    public static function buatOpnameDariStok(Stock $stock): StockOpname
    {
        $opname = StockOpname::create([
            'number' => StockOpname::generateNumber(StockOpname::DOCUMENT_PREFIX),
            'warehouse_id' => $stock->warehouse_id,
            'date' => today(),
            'status' => StockOpname::STATUS_DRAFT,
            'notes' => 'Dibuat dari Peringatan Stok.',
        ]);

        StockOpnameItem::create([
            'stock_opname_id' => $opname->id,
            'product_id' => $stock->product_id,
            'system_qty' => $stock->quantity,
            'counted_qty' => $stock->quantity,
        ]);

        Notification::make()
            ->title('Draf opname dibuat: '.$opname->number)
            ->body('Isi hasil hitung fisiknya, lalu selesaikan opname dari menu Opname Stok.')
            ->success()
            ->send();

        return $opname;
    }
}
