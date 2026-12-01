<?php

namespace App\Filament\Resources\CashBankTransactions\Tables;

use App\Models\CashBankTransaction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CashBankTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                TextColumn::make('cashBankAccount.name')
                    ->label('Rekening')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->colors([
                        'success' => 'Masuk',
                        'danger' => 'Keluar',
                    ])
                    ->getStateUsing(fn (CashBankTransaction $record): string => $record->typeLabel()),
                TextColumn::make('description')
                    ->label('Keterangan')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('counterAccount.name')
                    ->label('Akun Lawan')
                    ->formatStateUsing(fn ($state, CashBankTransaction $record): string => $record->counterAccount->code.' - '.$state),
                TextColumn::make('amount')
                    ->label('Jumlah')
                    ->numeric()
                    ->sortable()
                    ->getStateUsing(fn (CashBankTransaction $record): float => $record->signedAmount()),
                TextColumn::make('journalEntry.number')
                    ->label('Nomor Jurnal')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('reference_number')
                    ->label('Referensi')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('cash_bank_account_id')
                    ->label('Rekening')
                    ->relationship('cashBankAccount', 'name'),
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options([
                        CashBankTransaction::TYPE_IN => 'Masuk',
                        CashBankTransaction::TYPE_OUT => 'Keluar',
                    ]),
            ])
            ->recordActions([
            ])
            ->toolbarActions([
            ]);
    }
}
