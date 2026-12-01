<?php

namespace App\Filament\Pages;

use App\Services\TaxReportService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class LaporanPpnPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Akuntansi';

    protected static ?int $navigationSort = 68;

    protected static ?string $navigationLabel = 'Laporan PPN';

    protected static ?string $title = 'Laporan PPN';

    protected static ?string $slug = 'laporan-ppn';

    public ?array $data = [];

    public ?array $laporan = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('lihat akuntansi') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'dari_tanggal' => today()->copy()->startOfMonth()->toDateString(),
            'sampai_tanggal' => today()->copy()->endOfMonth()->toDateString(),
        ]);

        $this->hitung();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('dari_tanggal')
                    ->label('Dari Tanggal')
                    ->required()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(fn () => $this->hitung()),
                DatePicker::make('sampai_tanggal')
                    ->label('Sampai Tanggal')
                    ->required()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(fn () => $this->hitung()),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('filter-laporan'),
                Html::make(fn () => view('filament.pages.laporan-ppn', [
                    'laporan' => $this->laporan,
                ])->render()),
            ]);
    }

    public function hitung(): void
    {
        $dari = $this->data['dari_tanggal'] ?? today()->copy()->startOfMonth()->toDateString();
        $sampai = $this->data['sampai_tanggal'] ?? today()->copy()->endOfMonth()->toDateString();

        $this->laporan = TaxReportService::ringkasan(Carbon::parse($dari), Carbon::parse($sampai));
    }
}
