<?php

namespace App\Filament\Resources\GoodsReceipts\Pages;

use App\Filament\Concerns\PurchaseDocumentForm;
use App\Filament\Resources\GoodsReceipts\GoodsReceiptResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGoodsReceipt extends CreateRecord
{
    protected static string $resource = GoodsReceiptResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return array_merge($data, PurchaseDocumentForm::totalsFromFormData($data));
    }
}
