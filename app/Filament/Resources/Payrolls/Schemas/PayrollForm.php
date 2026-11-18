<?php

namespace App\Filament\Resources\Payrolls\Schemas;

use App\Models\Payroll;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class PayrollForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')
                    ->label('Karyawan')
                    ->relationship('employee', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('period')
                    ->label('Periode')
                    ->placeholder('2026-11')
                    ->required()
                    ->maxLength(7)
                    ->regex('/^\d{4}-\d{2}$/')
                    ->unique(ignoreRecord: true, modifyRuleUsing: function (Unique $rule, Get $get): Unique {
                        return $rule->where('employee_id', $get('employee_id'));
                    }),
                TextInput::make('base_salary')
                    ->label('Gaji Pokok')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('Rp'),
                TextInput::make('allowances')
                    ->label('Tunjangan')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('Rp'),
                TextInput::make('deductions')
                    ->label('Potongan')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('Rp'),
                TextInput::make('total_salary')
                    ->label('Gaji Bersih')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('Rp'),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        Payroll::STATUS_DRAFT => 'Draft',
                        Payroll::STATUS_FINAL => 'Final',
                        Payroll::STATUS_PAID => 'Dibayar',
                    ])
                    ->required()
                    ->default(Payroll::STATUS_DRAFT),
                DateTimePicker::make('paid_at')
                    ->label('Dibayar Pada'),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->columnSpanFull(),
            ]);
    }
}
