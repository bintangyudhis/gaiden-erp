<?php

namespace App\Filament\Resources\SalesReturns\Pages;

use App\Filament\Concerns\SalesDocumentForm;
use App\Filament\Resources\SalesReturns\SalesReturnResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSalesReturn extends EditRecord
{
    protected static string $resource = SalesReturnResource::class;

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
