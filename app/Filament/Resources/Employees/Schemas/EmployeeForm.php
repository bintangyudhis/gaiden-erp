<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Models\Employee;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('NIK')
                    ->required()
                    ->maxLength(20)
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(100),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true),
                TextInput::make('phone')
                    ->label('Telepon')
                    ->tel()
                    ->maxLength(30),
                Select::make('branch_id')
                    ->label('Cabang')
                    ->relationship('branch', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('department_id')
                    ->label('Departemen')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('designation_id')
                    ->label('Jabatan')
                    ->relationship('designation', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('user_id')
                    ->label('Akun Pengguna')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('gender')
                    ->label('Jenis Kelamin')
                    ->options([
                        Employee::GENDER_MALE => 'Laki-laki',
                        Employee::GENDER_FEMALE => 'Perempuan',
                    ]),
                DatePicker::make('birth_date')
                    ->label('Tanggal Lahir')
                    ->maxDate(now()),
                DatePicker::make('hire_date')
                    ->label('Tanggal Masuk')
                    ->required(),
                TextInput::make('base_salary')
                    ->label('Gaji Pokok')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('Rp'),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        Employee::STATUS_ACTIVE => 'Aktif',
                        Employee::STATUS_ON_LEAVE => 'Cuti',
                        Employee::STATUS_RESIGNED => 'Keluar',
                    ])
                    ->required()
                    ->default(Employee::STATUS_ACTIVE),
                Textarea::make('address')
                    ->label('Alamat')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->required(),
            ]);
    }
}
