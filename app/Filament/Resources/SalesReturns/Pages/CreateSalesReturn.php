<?php

namespace App\Filament\Resources\SalesReturns\Pages;

use App\Filament\Concerns\SalesDocumentForm;
use App\Filament\Resources\SalesReturns\SalesReturnResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSalesReturn extends CreateRecord
{
    protected static string $resource = SalesReturnResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return array_merge($data, SalesDocumentForm::totalsFromFormData($data));
    }
}
