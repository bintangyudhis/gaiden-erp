<?php

namespace App\Filament\Resources\JournalEntries\Schemas;

use App\Models\JournalEntry;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class JournalEntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->label('Nomor')
                    ->disabled()
                    ->dehydrated(false)
                    ->placeholder('Otomatis'),
                DatePicker::make('date')
                    ->label('Tanggal')
                    ->required()
                    ->default(today()),
                TextInput::make('description')
                    ->label('Keterangan')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('reference_type')
                    ->label('Jenis Referensi')
                    ->maxLength(60)
                    ->placeholder('Penjualan, Pembelian, Modal'),
                TextInput::make('reference_number')
                    ->label('Nomor Referensi')
                    ->maxLength(30),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        JournalEntry::STATUS_DRAFT => 'Draft',
                        JournalEntry::STATUS_POSTED => 'Diposting',
                        JournalEntry::STATUS_CANCELLED => 'Dibatalkan',
                    ])
                    ->required()
                    ->default(JournalEntry::STATUS_DRAFT),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->columnSpanFull(),
                Repeater::make('lines')
                    ->label('Baris Jurnal')
                    ->relationship()
                    ->schema([
                        Select::make('account_id')
                            ->label('Akun')
                            ->relationship('account', 'name')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => $record->code.' — '.$record->name)
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('debit')
                            ->label('Debit')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->minValue(0),
                        TextInput::make('credit')
                            ->label('Kredit')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->minValue(0),
                        TextInput::make('description')
                            ->label('Keterangan Baris')
                            ->maxLength(255),
                    ])
                    ->columns(4)
                    ->defaultItems(2)
                    ->minItems(2)
                    ->addActionLabel('Tambah Baris')
                    ->rules([
                        function (string $attribute, mixed $value, \Closure $fail): void {
                            $lines = is_array($value) ? array_values($value) : [];
                            $debit = 0;
                            $credit = 0;

                            foreach ($lines as $line) {
                                $lineDebit = (float) ($line['debit'] ?? 0);
                                $lineCredit = (float) ($line['credit'] ?? 0);

                                if ($lineDebit > 0 && $lineCredit > 0) {
                                    $fail('Satu baris jurnal hanya boleh berisi debit atau kredit, tidak keduanya.');

                                    return;
                                }

                                if ($lineDebit <= 0 && $lineCredit <= 0) {
                                    $fail('Setiap baris jurnal harus berisi debit atau kredit di atas nol.');

                                    return;
                                }

                                $debit += $lineDebit;
                                $credit += $lineCredit;
                            }

                            if (round($debit, 2) !== round($credit, 2)) {
                                $fail('Jurnal tidak seimbang: total debit harus sama dengan total kredit.');
                            }
                        },
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
