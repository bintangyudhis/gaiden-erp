<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Filament\Resources\Roles\Tables\RolesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;
use UnitEnum;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'Pengguna dan Peran';

    protected static ?int $navigationSort = 11;

    protected static ?string $modelLabel = 'Peran';

    protected static ?string $pluralModelLabel = 'Peran';

    public static function form(Schema $schema): Schema
    {
        return RoleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RolesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('kelola peran') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('kelola peran') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('kelola peran') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('kelola peran') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('kelola peran') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('kelola peran') ?? false;
    }
}
