<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesAccounting
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lihat akuntansi') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('buat akuntansi') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('ubah akuntansi') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('hapus akuntansi') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('lihat akuntansi') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('hapus akuntansi') ?? false;
    }
}
