<?php

namespace App\Filament\Resources\ApiTokens\Pages;

use App\Filament\Resources\ApiTokens\ApiTokenResource;
use App\Models\User;
use App\Services\ApiTokenService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateApiToken extends CreateRecord
{
    protected static string $resource = ApiTokenResource::class;

    protected ?string $tokenBaru = null;

    protected function handleRecordCreation(array $data): Model
    {
        $pengguna = User::findOrFail($data['pengguna_id']);

        $baru = app(ApiTokenService::class)->create($pengguna, $data['name'], $data['abilities']);

        $this->tokenBaru = $baru->plainTextToken;

        return $baru->accessToken;
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Token API dibuat')
            ->body('Salin token ini sekarang, token tidak akan ditampilkan lagi: '.$this->tokenBaru);
    }
}
