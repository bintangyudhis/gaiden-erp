<?php

namespace App\Filament\Resources\PurchaseOrders\Schemas;

use App\Filament\Concerns\PurchaseDocumentForm;
use App\Models\PurchaseOrder;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Schema;

class PurchaseOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...PurchaseDocumentForm::headerFields(
                    [
                        PurchaseOrder::STATUS_DRAFT => 'Draft',
                        PurchaseOrder::STATUS_SENT => 'Dikirim',
                        PurchaseOrder::STATUS_APPROVED => 'Disetujui',
                        PurchaseOrder::STATUS_REJECTED => 'Ditolak',
                        PurchaseOrder::STATUS_CANCELLED => 'Dibatalkan',
                        PurchaseOrder::STATUS_COMPLETED => 'Selesai',
                    ],
                    PurchaseOrder::STATUS_DRAFT,
                ),
                DatePicker::make('expected_date')
                    ->label('Perkiraan Datang'),
                PurchaseDocumentForm::itemsRepeater(),
            ]);
    }
}
