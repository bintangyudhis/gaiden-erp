<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesInventory
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lihat inventaris') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('buat inventaris') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('ubah inventaris') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('hapus inventaris') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('lihat inventaris') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('hapus inventaris') ?? false;
    }
}
