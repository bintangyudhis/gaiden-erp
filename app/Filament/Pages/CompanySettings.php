<?php

namespace App\Filament\Pages;

use App\Models\CompanySetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class CompanySettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 30;

    protected static ?string $navigationLabel = 'Pengaturan Perusahaan';

    protected static ?string $title = 'Pengaturan Perusahaan';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('kelola pengaturan') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'nama_perusahaan' => CompanySetting::get('nama_perusahaan', 'Gaiden'),
            'alamat' => CompanySetting::get('alamat', ''),
            'telepon' => CompanySetting::get('telepon', ''),
            'email' => CompanySetting::get('email', ''),
            'npwp' => CompanySetting::get('npwp', ''),
            'mata_uang' => CompanySetting::get('mata_uang', 'IDR'),
            'tarif_ppn' => CompanySetting::get('tarif_ppn', 11),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Perusahaan')
                    ->schema([
                        TextInput::make('nama_perusahaan')
                            ->label('Nama Perusahaan')
                            ->required()
                            ->maxLength(100),
                        Textarea::make('alamat')
                            ->label('Alamat')
                            ->rows(3)
                            ->maxLength(255),
                        TextInput::make('telepon')
                            ->label('Telepon')
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(100),
                        TextInput::make('npwp')
                            ->label('NPWP')
                            ->maxLength(30),
                    ]),
                Section::make('Pajak dan Mata Uang')
                    ->schema([
                        Select::make('mata_uang')
                            ->label('Mata Uang')
                            ->options([
                                'IDR' => 'Rupiah (IDR)',
                                'USD' => 'Dolar AS (USD)',
                                'SGD' => 'Dolar Singapura (SGD)',
                            ])
                            ->required(),
                        TextInput::make('tarif_ppn')
                            ->label('Tarif PPN (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required()
                            ->suffix('%'),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * Di Filament 5 tampilan halaman hanya merender skema konten,
     * jadi formulir harus disematkan di sini supaya tampil. Tanpa
     * ini halaman pengaturan tampil kosong.
     */
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make($this->getFormActions()),
                    ]),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Pengaturan')
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        CompanySetting::set('nama_perusahaan', $data['nama_perusahaan']);
        CompanySetting::set('alamat', $data['alamat'] ?? '');
        CompanySetting::set('telepon', $data['telepon'] ?? '');
        CompanySetting::set('email', $data['email'] ?? '');
        CompanySetting::set('npwp', $data['npwp'] ?? '');
        CompanySetting::set('mata_uang', $data['mata_uang']);
        CompanySetting::set('tarif_ppn', $data['tarif_ppn'], 'pajak');

        Notification::make()
            ->title('Pengaturan perusahaan disimpan')
            ->success()
            ->send();
    }
}
