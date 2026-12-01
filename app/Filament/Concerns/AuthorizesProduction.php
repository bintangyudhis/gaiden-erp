<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesProduction
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lihat produksi') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('buat produksi') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('ubah produksi') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('hapus produksi') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('lihat produksi') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('hapus produksi') ?? false;
    }
}
