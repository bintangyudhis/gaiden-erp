<?php

namespace App\Filament\Resources\SalesOrders\Schemas;

use App\Filament\Concerns\SalesDocumentForm;
use App\Models\SalesOrder;
use Filament\Schemas\Schema;

class SalesOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...SalesDocumentForm::headerFields(
                    [
                        SalesOrder::STATUS_DRAFT => 'Draft',
                        SalesOrder::STATUS_CONFIRMED => 'Dikonfirmasi',
                        SalesOrder::STATUS_SHIPPED => 'Dikirim',
                        SalesOrder::STATUS_COMPLETED => 'Selesai',
                        SalesOrder::STATUS_CANCELLED => 'Dibatalkan',
                    ],
                    SalesOrder::STATUS_DRAFT,
                ),
                SalesDocumentForm::itemsRepeater(),
            ]);
    }
}
