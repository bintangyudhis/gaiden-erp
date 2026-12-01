<?php

namespace App\Filament\Resources\ProductionOrders\Pages;

use App\Filament\Resources\ProductionOrders\ProductionOrderResource;
use App\Models\ProductionOrder;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProductionOrder extends EditRecord
{
    protected static string $resource = ProductionOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /** Selama masih draft, kebutuhan bahan selalu mengikuti jumlah produksi terakhir. */
    protected function afterSave(): void
    {
        if ($this->record->status === ProductionOrder::STATUS_DRAFT) {
            $this->record->syncItemsFromBom();
        }
    }
}
