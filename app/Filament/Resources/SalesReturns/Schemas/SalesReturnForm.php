<?php

namespace App\Filament\Resources\SalesReturns\Schemas;

use App\Filament\Concerns\SalesDocumentForm;
use App\Models\SalesReturn;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class SalesReturnForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...SalesDocumentForm::headerFields(
                    [
                        SalesReturn::STATUS_DRAFT => 'Draft',
                        SalesReturn::STATUS_APPROVED => 'Disetujui',
                        SalesReturn::STATUS_REJECTED => 'Ditolak',
                    ],
                    SalesReturn::STATUS_DRAFT,
                ),
                Select::make('sales_invoice_id')
                    ->label('Invoice Asal')
                    ->relationship('salesInvoice', 'number')
                    ->searchable()
                    ->preload(),
                SalesDocumentForm::itemsRepeater(),
            ]);
    }
}
