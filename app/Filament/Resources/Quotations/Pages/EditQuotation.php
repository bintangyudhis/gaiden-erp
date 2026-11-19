<?php

namespace App\Filament\Resources\Quotations\Pages;

use App\Filament\Concerns\SalesDocumentForm;
use App\Filament\Resources\Quotations\QuotationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditQuotation extends EditRecord
{
    protected static string $resource = QuotationResource::class;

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
