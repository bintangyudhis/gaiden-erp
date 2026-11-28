<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesHr
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lihat hr') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('buat hr') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('ubah hr') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('hapus hr') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('lihat hr') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('hapus hr') ?? false;
    }
}
