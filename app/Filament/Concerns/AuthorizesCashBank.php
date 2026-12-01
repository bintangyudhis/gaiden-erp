<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesCashBank
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lihat kas bank') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('buat kas bank') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('ubah kas bank') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('hapus kas bank') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('lihat kas bank') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('hapus kas bank') ?? false;
    }
}
