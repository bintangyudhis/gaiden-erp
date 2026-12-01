<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesFixedAsset
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lihat aset tetap') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('buat aset tetap') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('ubah aset tetap') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('hapus aset tetap') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('lihat aset tetap') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('hapus aset tetap') ?? false;
    }
}
