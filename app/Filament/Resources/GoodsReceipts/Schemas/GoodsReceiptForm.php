<?php

namespace App\Filament\Resources\GoodsReceipts\Schemas;

use App\Filament\Concerns\PurchaseDocumentForm;
use App\Models\GoodsReceipt;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class GoodsReceiptForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...PurchaseDocumentForm::headerFields(
                    [
                        GoodsReceipt::STATUS_DRAFT => 'Draft',
                        GoodsReceipt::STATUS_RECEIVED => 'Diterima',
                        GoodsReceipt::STATUS_CANCELLED => 'Dibatalkan',
                    ],
                    GoodsReceipt::STATUS_DRAFT,
                ),
                Select::make('purchase_order_id')
                    ->label('Purchase Order')
                    ->relationship('purchaseOrder', 'number')
                    ->searchable()
                    ->preload(),
                PurchaseDocumentForm::itemsRepeater(),
            ]);
    }
}
