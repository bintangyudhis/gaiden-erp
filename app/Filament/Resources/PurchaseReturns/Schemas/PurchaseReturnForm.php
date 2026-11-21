<?php

namespace App\Filament\Resources\PurchaseReturns\Schemas;

use App\Filament\Concerns\PurchaseDocumentForm;
use App\Models\PurchaseReturn;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class PurchaseReturnForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...PurchaseDocumentForm::headerFields(
                    [
                        PurchaseReturn::STATUS_DRAFT => 'Draft',
                        PurchaseReturn::STATUS_APPROVED => 'Disetujui',
                        PurchaseReturn::STATUS_REJECTED => 'Ditolak',
                    ],
                    PurchaseReturn::STATUS_DRAFT,
                ),
                Select::make('purchase_invoice_id')
                    ->label('Invoice Pembelian')
                    ->relationship('purchaseInvoice', 'number')
                    ->searchable()
                    ->preload(),
                PurchaseDocumentForm::itemsRepeater(),
            ]);
    }
}
