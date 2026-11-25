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

class NeracaPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Akuntansi';

    protected static ?int $navigationSort = 63;

    protected static ?string $navigationLabel = 'Neraca';

    protected static ?string $title = 'Neraca';

    protected static ?string $slug = 'neraca';

    public ?array $data = [];

    public ?array $laporan = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('lihat akuntansi') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'per_tanggal' => today()->toDateString(),
        ]);

        $this->hitung();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('per_tanggal')
                    ->label('Per Tanggal')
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
                Html::make(fn () => view('filament.pages.laporan-neraca', [
                    'laporan' => $this->laporan,
                ])->render()),
            ]);
    }

    public function hitung(): void
    {
        $tanggal = $this->data['per_tanggal'] ?? today()->toDateString();

        $this->laporan = FinancialReportService::neraca(Carbon::parse($tanggal));
    }
}
