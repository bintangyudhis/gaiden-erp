<?php

namespace App\Filament\Resources\Payrolls\Tables;

use App\Models\Payroll;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PayrollsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')
                    ->label('Karyawan')
                    ->searchable(),
                TextColumn::make('period')
                    ->label('Periode')
                    ->sortable(),
                TextColumn::make('base_salary')
                    ->label('Gaji Pokok')
                    ->money('IDR'),
                TextColumn::make('allowances')
                    ->label('Tunjangan')
                    ->money('IDR'),
                TextColumn::make('deductions')
                    ->label('Potongan')
                    ->money('IDR'),
                TextColumn::make('total_salary')
                    ->label('Gaji Bersih')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'gray' => 'draft',
                        'warning' => 'final',
                        'success' => 'dibayar',
                    ]),
                TextColumn::make('paid_at')
                    ->label('Dibayar Pada')
                    ->dateTime(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'final' => 'Final',
                        'dibayar' => 'Dibayar',
                    ]),
            ])
            ->recordActions([
                Action::make('tandai_dibayar')
                    ->label('Tandai Dibayar')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Payroll $record): bool => ! $record->isPaid() && (auth()->user()?->can('kelola penggajian') ?? false))
                    ->action(fn (Payroll $record): mixed => $record->markAsPaid()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
