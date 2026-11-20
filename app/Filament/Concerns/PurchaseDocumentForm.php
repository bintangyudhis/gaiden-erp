<?php

namespace App\Filament\Concerns;

use App\Models\Contact;
use App\Models\Product;
use App\Services\PurchaseCalculator;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;

final class PurchaseDocumentForm
{
    /**
     * Kolom header yang sama di semua dokumen pembelian: pemasok,
     * cabang, gudang, tanggal, status, diskon, dan total yang dihitung.
     * Nomor dokumen dibuat otomatis saat disimpan, jadi kolomnya hanya tampil.
     * Pilihan pemasok hanya kontak bertipe pemasok.
     */
    public static function headerFields(array $statusOptions, string $defaultStatus): array
    {
        return [
            TextInput::make('number')
                ->label('Nomor')
                ->disabled()
                ->dehydrated(false)
                ->placeholder('Otomatis'),
            Select::make('contact_id')
                ->label('Pemasok')
                ->relationship('contact', 'name', modifyQueryUsing: fn (Builder $query) => $query->where('type', Contact::TYPE_SUPPLIER))
                ->searchable()
                ->preload()
                ->required(),
            Select::make('branch_id')
                ->label('Cabang')
                ->relationship('branch', 'name')
                ->searchable()
                ->preload(),
            Select::make('warehouse_id')
                ->label('Gudang')
                ->relationship('warehouse', 'name')
                ->searchable()
                ->preload(),
            DatePicker::make('date')
                ->label('Tanggal')
                ->required()
                ->default(today()),
            Select::make('status')
                ->label('Status')
                ->options($statusOptions)
                ->required()
                ->default($defaultStatus),
            TextInput::make('discount')
                ->label('Diskon')
                ->numeric()
                ->default(0)
                ->prefix('Rp')
                ->minValue(0),
            TextInput::make('subtotal')
                ->label('Subtotal')
                ->numeric()
                ->disabled()
                ->dehydrated()
                ->prefix('Rp')
                ->default(0),
            TextInput::make('tax')
                ->label('PPN 11%')
                ->numeric()
                ->disabled()
                ->dehydrated()
                ->prefix('Rp')
                ->default(0),
            TextInput::make('total')
                ->label('Total')
                ->numeric()
                ->disabled()
                ->dehydrated()
                ->prefix('Rp')
                ->default(0),
            Textarea::make('notes')
                ->label('Catatan')
                ->columnSpanFull(),
        ];
    }

    /** Repeater baris item dengan subtotal yang dihitung otomatis per baris. */
    public static function itemsRepeater(): Repeater
    {
        return Repeater::make('items')
            ->label('Item')
            ->relationship()
            ->schema([
                Select::make('product_id')
                    ->label('Produk')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->afterStateUpdated(function (Set $set, Get $get): void {
                        $product = Product::find($get('product_id'));

                        if ($product) {
                            $set('unit_price', (float) $product->purchase_price);
                        }

                        self::recalculateItem($set, $get);
                    }),
                TextInput::make('qty')
                    ->label('Qty')
                    ->numeric()
                    ->required()
                    ->default(1)
                    ->minValue(0)
                    ->afterStateUpdated(fn (Set $set, Get $get): mixed => self::recalculateItem($set, $get)),
                TextInput::make('unit_price')
                    ->label('Harga Beli')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->prefix('Rp')
                    ->minValue(0)
                    ->afterStateUpdated(fn (Set $set, Get $get): mixed => self::recalculateItem($set, $get)),
                TextInput::make('discount')
                    ->label('Diskon')
                    ->numeric()
                    ->default(0)
                    ->prefix('Rp')
                    ->minValue(0)
                    ->afterStateUpdated(fn (Set $set, Get $get): mixed => self::recalculateItem($set, $get)),
                TextInput::make('subtotal')
                    ->label('Subtotal')
                    ->numeric()
                    ->disabled()
                    ->dehydrated()
                    ->prefix('Rp')
                    ->default(0),
            ])
            ->columns(5)
            ->defaultItems(1)
            ->addActionLabel('Tambah Item')
            ->columnSpanFull();
    }

    public static function recalculateItem(Set $set, Get $get): void
    {
        $set('subtotal', PurchaseCalculator::itemSubtotal(
            (float) $get('qty'),
            (float) $get('unit_price'),
            (float) $get('discount'),
        ));
    }

    /** Hitung total dokumen dari data form sebelum disimpan. */
    public static function totalsFromFormData(array $data): array
    {
        return PurchaseCalculator::calculate($data['items'] ?? [], (float) ($data['discount'] ?? 0));
    }
}
