<?php

namespace App\Filament\Resources\SalesOrders\Pages;

use App\Filament\Concerns\SalesDocumentForm;
use App\Filament\Resources\SalesOrders\SalesOrderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSalesOrder extends EditRecord
{
    protected static string $resource = SalesOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return array_merge($data, SalesDocumentForm::totalsFromFormData($data));
    }
}
