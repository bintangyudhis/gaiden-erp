<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesApiToken
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('kelola token api') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('kelola token api') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('kelola token api') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('kelola token api') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('kelola token api') ?? false;
    }
}
