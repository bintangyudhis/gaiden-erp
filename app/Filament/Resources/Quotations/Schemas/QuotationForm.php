<?php

namespace App\Filament\Resources\Quotations\Schemas;

use App\Filament\Concerns\SalesDocumentForm;
use App\Models\Quotation;
use Filament\Schemas\Schema;

class QuotationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...SalesDocumentForm::headerFields(
                    [
                        Quotation::STATUS_DRAFT => 'Draft',
                        Quotation::STATUS_SENT => 'Dikirim',
                        Quotation::STATUS_APPROVED => 'Disetujui',
                        Quotation::STATUS_REJECTED => 'Ditolak',
                        Quotation::STATUS_EXPIRED => 'Kedaluwarsa',
                    ],
                    Quotation::STATUS_DRAFT,
                ),
                SalesDocumentForm::itemsRepeater(),
            ]);
    }
}
