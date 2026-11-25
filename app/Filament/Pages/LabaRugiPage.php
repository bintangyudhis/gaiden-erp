<?php

namespace App\Filament\Pages;

use App\Services\FinancialReportService;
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

class LabaRugiPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Akuntansi';

    protected static ?int $navigationSort = 64;

    protected static ?string $navigationLabel = 'Laba Rugi';

    protected static ?string $title = 'Laporan Laba Rugi';

    protected static ?string $slug = 'laba-rugi';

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
            'sampai_tanggal' => today()->toDateString(),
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
                Html::make(fn () => view('filament.pages.laporan-laba-rugi', [
                    'laporan' => $this->laporan,
                ])->render()),
            ]);
    }

    public function hitung(): void
    {
        $dari = $this->data['dari_tanggal'] ?? today()->copy()->startOfMonth()->toDateString();
        $sampai = $this->data['sampai_tanggal'] ?? today()->toDateString();

        $this->laporan = FinancialReportService::labaRugi(Carbon::parse($dari), Carbon::parse($sampai));
    }
}
