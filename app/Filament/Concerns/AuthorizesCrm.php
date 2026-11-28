<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesCrm
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lihat crm') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('buat crm') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('ubah crm') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('hapus crm') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('lihat crm') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('hapus crm') ?? false;
    }
}
