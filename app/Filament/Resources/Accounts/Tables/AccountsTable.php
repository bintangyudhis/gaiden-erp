<?php

namespace App\Filament\Resources\Accounts\Tables;

use App\Models\Account;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Akun')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->colors([
                        'info' => Account::TYPE_ASSET,
                        'warning' => Account::TYPE_LIABILITY,
                        'success' => Account::TYPE_EQUITY,
                        'primary' => Account::TYPE_REVENUE,
                        'danger' => Account::TYPE_EXPENSE,
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Account::TYPE_ASSET => 'Aset',
                        Account::TYPE_LIABILITY => 'Kewajiban',
                        Account::TYPE_EQUITY => 'Ekuitas',
                        Account::TYPE_REVENUE => 'Pendapatan',
                        Account::TYPE_EXPENSE => 'Beban',
                        default => $state,
                    }),
                TextColumn::make('parent.name')
                    ->label('Akun Induk')
                    ->searchable(),
                TextColumn::make('normal_balance')
                    ->label('Saldo Normal')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === Account::NORMAL_DEBIT ? 'Debit' : 'Kredit'),
                TextColumn::make('balance')
                    ->label('Saldo')
                    ->money('IDR')
                    ->getStateUsing(fn (Account $record): float => $record->balance()),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options([
                        Account::TYPE_ASSET => 'Aset',
                        Account::TYPE_LIABILITY => 'Kewajiban',
                        Account::TYPE_EQUITY => 'Ekuitas',
                        Account::TYPE_REVENUE => 'Pendapatan',
                        Account::TYPE_EXPENSE => 'Beban',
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
