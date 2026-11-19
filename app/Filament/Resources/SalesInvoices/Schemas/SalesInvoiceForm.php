<?php

namespace App\Filament\Resources\SalesInvoices\Schemas;

use App\Filament\Concerns\SalesDocumentForm;
use App\Models\SalesInvoice;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Schema;

class SalesInvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...SalesDocumentForm::headerFields(
                    [
                        SalesInvoice::STATUS_DRAFT => 'Draft',
                        SalesInvoice::STATUS_SENT => 'Terkirim',
                        SalesInvoice::STATUS_PAID => 'Lunas',
                        SalesInvoice::STATUS_CANCELLED => 'Dibatalkan',
                    ],
                    SalesInvoice::STATUS_DRAFT,
                ),
                DatePicker::make('due_date')
                    ->label('Jatuh Tempo'),
                SalesDocumentForm::itemsRepeater(),
            ]);
    }
}
