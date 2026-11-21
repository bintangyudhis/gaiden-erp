<?php

namespace App\Filament\Resources\PurchaseReturns\Pages;

use App\Filament\Concerns\PurchaseDocumentForm;
use App\Filament\Resources\PurchaseReturns\PurchaseReturnResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseReturn extends CreateRecord
{
    protected static string $resource = PurchaseReturnResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return array_merge($data, PurchaseDocumentForm::totalsFromFormData($data));
    }
}
