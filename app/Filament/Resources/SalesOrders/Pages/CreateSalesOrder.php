<?php

namespace App\Filament\Resources\SalesOrders\Pages;

use App\Filament\Concerns\SalesDocumentForm;
use App\Filament\Resources\SalesOrders\SalesOrderResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSalesOrder extends CreateRecord
{
    protected static string $resource = SalesOrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return array_merge($data, SalesDocumentForm::totalsFromFormData($data));
    }
}
