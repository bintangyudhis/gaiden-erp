<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\LeadStage;
use Filament\Resources\Pages\CreateRecord;

class CreateLead extends CreateRecord
{
    protected static string $resource = LeadResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['lead_stage_id'])) {
            $data['lead_stage_id'] = LeadStage::where('is_default', true)->first()?->id;
        }

        return $data;
    }
}
