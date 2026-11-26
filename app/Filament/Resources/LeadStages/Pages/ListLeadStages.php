<?php

namespace App\Filament\Resources\LeadStages\Pages;

use App\Filament\Resources\LeadStages\LeadStageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLeadStages extends ListRecords
{
    protected static string $resource = LeadStageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
