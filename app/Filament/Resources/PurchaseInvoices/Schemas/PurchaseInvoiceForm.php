<?php

namespace App\Filament\Resources\PurchaseInvoices\Schemas;

use App\Filament\Concerns\PurchaseDocumentForm;
use App\Models\PurchaseInvoice;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class PurchaseInvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...PurchaseDocumentForm::headerFields(
                    [
                        PurchaseInvoice::STATUS_DRAFT => 'Draft',
                        PurchaseInvoice::STATUS_SENT => 'Terkirim',
                        PurchaseInvoice::STATUS_PAID => 'Lunas',
                        PurchaseInvoice::STATUS_CANCELLED => 'Dibatalkan',
                    ],
                    PurchaseInvoice::STATUS_DRAFT,
                ),
                DatePicker::make('due_date')
                    ->label('Jatuh Tempo'),
                Select::make('goods_receipt_id')
                    ->label('Penerimaan Barang')
                    ->relationship('goodsReceipt', 'number')
                    ->searchable()
                    ->preload(),
                Select::make('purchase_order_id')
                    ->label('Purchase Order')
                    ->relationship('purchaseOrder', 'number')
                    ->searchable()
                    ->preload(),
                PurchaseDocumentForm::itemsRepeater(),
            ]);
    }
}
