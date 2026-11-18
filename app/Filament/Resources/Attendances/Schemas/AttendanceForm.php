<?php

namespace App\Filament\Resources\Attendances\Schemas;

use App\Models\Attendance;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;

class AttendanceForm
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
                DatePicker::make('date')
                    ->label('Tanggal')
                    ->required()
                    ->maxDate(now()),
                TimePicker::make('check_in')
                    ->label('Jam Masuk')
                    ->seconds(false),
                TimePicker::make('check_out')
                    ->label('Jam Keluar')
                    ->seconds(false),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        Attendance::STATUS_PRESENT => 'Hadir',
                        Attendance::STATUS_LATE => 'Terlambat',
                        Attendance::STATUS_PERMIT => 'Izin',
                        Attendance::STATUS_SICK => 'Sakit',
                        Attendance::STATUS_ABSENT => 'Alpa',
                    ])
                    ->required()
                    ->default(Attendance::STATUS_PRESENT),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->columnSpanFull(),
            ]);
    }
}
