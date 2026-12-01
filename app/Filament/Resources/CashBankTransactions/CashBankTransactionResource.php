<?php

namespace App\Filament\Resources\CashBankTransactions;

use App\Filament\Concerns\AuthorizesCashBank;
use App\Filament\Resources\CashBankTransactions\Pages\CreateCashBankTransaction;
use App\Filament\Resources\CashBankTransactions\Pages\ListCashBankTransactions;
use App\Filament\Resources\CashBankTransactions\Schemas\CashBankTransactionForm;
use App\Filament\Resources\CashBankTransactions\Tables\CashBankTransactionsTable;
use App\Models\CashBankTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CashBankTransactionResource extends Resource
{
    use AuthorizesCashBank;

    protected static ?string $model = CashBankTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Akuntansi';

    protected static ?int $navigationSort = 67;

    protected static ?string $modelLabel = 'Transaksi Kas Bank';

    protected static ?string $pluralModelLabel = 'Transaksi Kas Bank';

    public static function form(Schema $schema): Schema
    {
        return CashBankTransactionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CashBankTransactionsTable::configure($table);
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
            'index' => ListCashBankTransactions::route('/'),
            'create' => CreateCashBankTransaction::route('/create'),
        ];
    }

    /**
     * Transaksi yang sudah tercatat tidak bisa diubah atau dihapus:
     * jurnal pasangannya sudah diposting dan terkunci, sama seperti
     * aturan jurnal umum. Koreksi dilakukan dengan transaksi lawan.
     */
    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
