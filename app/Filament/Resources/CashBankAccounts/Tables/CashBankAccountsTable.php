<?php

namespace App\Filament\Resources\CashBankAccounts\Tables;

use App\Models\CashBankAccount;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CashBankAccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Rekening')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->colors([
                        'success' => 'Kas',
                        'info' => 'Bank',
                    ])
                    ->getStateUsing(fn (CashBankAccount $record): string => $record->typeLabel()),
                TextColumn::make('bank_name')
                    ->label('Bank')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('account_number')
                    ->label('Nomor Rekening')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('account.name')
                    ->label('Akun Buku Besar')
                    ->formatStateUsing(fn ($state, CashBankAccount $record): string => $record->account->code.' - '.$state),
                TextColumn::make('saldo')
                    ->label('Saldo')
                    ->numeric()
                    ->sortable(false)
                    ->getStateUsing(fn (CashBankAccount $record): float => $record->balance()),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Terakhir Diubah')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options([
                        CashBankAccount::TYPE_KAS => 'Kas',
                        CashBankAccount::TYPE_BANK => 'Bank',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
