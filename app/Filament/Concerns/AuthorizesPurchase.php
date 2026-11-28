<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesPurchase
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lihat pembelian') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('buat pembelian') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('ubah pembelian') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('hapus pembelian') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('lihat pembelian') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('hapus pembelian') ?? false;
    }
}
