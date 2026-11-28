<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesSales
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lihat penjualan') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('buat penjualan') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('ubah penjualan') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('hapus penjualan') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('lihat penjualan') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('hapus penjualan') ?? false;
    }
}
