<?php

namespace App\Filament\Resources\LeadActivities\Pages;

use App\Filament\Resources\LeadActivities\LeadActivityResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLeadActivity extends CreateRecord
{
    protected static string $resource = LeadActivityResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by_id'] = auth()->id();

        return $data;
    }
}
