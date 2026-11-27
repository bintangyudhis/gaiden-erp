<?php

namespace App\Services;

use App\Models\User;
use App\Support\ApiTokenAbilities;
use InvalidArgumentException;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

class ApiTokenService
{
    public function create(User $user, string $name, array $abilities): NewAccessToken
    {
        if (trim($name) === '') {
            throw new InvalidArgumentException('Nama token wajib diisi.');
        }

        if ($abilities === []) {
            throw new InvalidArgumentException('Pilih minimal satu kemampuan token.');
        }

        if (! ApiTokenAbilities::isValid($abilities)) {
            throw new InvalidArgumentException('Ada kemampuan token yang tidak dikenal.');
        }

        return $user->createToken($name, array_values(array_unique($abilities)));
    }

    public function revoke(PersonalAccessToken $token): void
    {
        $token->delete();
    }
}
