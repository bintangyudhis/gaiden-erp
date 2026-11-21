<?php

namespace App\Filament\Resources\PurchaseInvoices\Pages;

use App\Filament\Concerns\PurchaseDocumentForm;
use App\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseInvoice extends CreateRecord
{
    protected static string $resource = PurchaseInvoiceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return array_merge($data, PurchaseDocumentForm::totalsFromFormData($data));
    }
}
