<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesMasterData
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lihat data master') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('buat data master') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('ubah data master') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('hapus data master') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('lihat data master') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('hapus data master') ?? false;
    }
}
