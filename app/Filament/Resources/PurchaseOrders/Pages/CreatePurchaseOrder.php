<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Concerns\PurchaseDocumentForm;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseOrder extends CreateRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return array_merge($data, PurchaseDocumentForm::totalsFromFormData($data));
    }
}
