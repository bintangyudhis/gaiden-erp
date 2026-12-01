<?php

namespace App\Filament\Resources\CashBankAccounts;

use App\Filament\Concerns\AuthorizesCashBank;
use App\Filament\Resources\CashBankAccounts\Pages\CreateCashBankAccount;
use App\Filament\Resources\CashBankAccounts\Pages\EditCashBankAccount;
use App\Filament\Resources\CashBankAccounts\Pages\ListCashBankAccounts;
use App\Filament\Resources\CashBankAccounts\Schemas\CashBankAccountForm;
use App\Filament\Resources\CashBankAccounts\Tables\CashBankAccountsTable;
use App\Models\CashBankAccount;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class CashBankAccountResource extends Resource
{
    use AuthorizesCashBank;

    protected static ?string $model = CashBankAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    protected static string|UnitEnum|null $navigationGroup = 'Akuntansi';

    protected static ?int $navigationSort = 66;

    protected static ?string $modelLabel = 'Kas dan Bank';

    protected static ?string $pluralModelLabel = 'Kas dan Bank';

    public static function form(Schema $schema): Schema
    {
        return CashBankAccountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CashBankAccountsTable::configure($table);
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
            'index' => ListCashBankAccounts::route('/'),
            'create' => CreateCashBankAccount::route('/create'),
            'edit' => EditCashBankAccount::route('/{record}/edit'),
        ];
    }
}
