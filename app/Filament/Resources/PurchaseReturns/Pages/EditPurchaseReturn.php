<?php

namespace App\Filament\Resources\PurchaseReturns\Pages;

use App\Filament\Concerns\PurchaseDocumentForm;
use App\Filament\Resources\PurchaseReturns\PurchaseReturnResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPurchaseReturn extends EditRecord
{
    protected static string $resource = PurchaseReturnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return array_merge($data, PurchaseDocumentForm::totalsFromFormData($data));
    }
}
