@if ($laporan)
    <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">
            Neraca per {{ \Carbon\Carbon::parse($laporan['date'])->format('d F Y') }}
        </h2>

        <h3 class="mt-6 text-sm font-semibold text-gray-950 dark:text-white">Aset</h3>
        @foreach ($laporan['aset'] as $kelompok)
            <p class="mt-3 text-sm font-medium text-gray-500">{{ $kelompok['group'] }}</p>
            <table class="mt-1 w-full text-sm">
                <tbody>
                    @foreach ($kelompok['rows'] as $baris)
                        <tr class="border-t border-gray-200 dark:border-white/10">
                            <td class="py-2 pr-2 text-gray-500">{{ $baris['code'] }}</td>
                            <td class="py-2 pr-2">{{ $baris['name'] }}</td>
                            <td class="py-2 text-right tabular-nums">{{ number_format($baris['balance'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="border-t border-gray-200 font-semibold dark:border-white/10">
                        <td class="py-2 pr-2" colspan="2">Subtotal {{ $kelompok['group'] }}</td>
                        <td class="py-2 text-right tabular-nums">{{ number_format($kelompok['subtotal'], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        @endforeach
        <p class="mt-4 flex justify-between border-t-2 border-gray-950 pt-2 text-sm font-bold dark:border-white">
            <span>Total Aset</span>
            <span class="tabular-nums">{{ number_format($laporan['total_aset'], 0, ',', '.') }}</span>
        </p>

        <h3 class="mt-8 text-sm font-semibold text-gray-950 dark:text-white">Kewajiban</h3>
        @foreach ($laporan['kewajiban'] as $kelompok)
            <p class="mt-3 text-sm font-medium text-gray-500">{{ $kelompok['group'] }}</p>
            <table class="mt-1 w-full text-sm">
                <tbody>
                    @foreach ($kelompok['rows'] as $baris)
                        <tr class="border-t border-gray-200 dark:border-white/10">
                            <td class="py-2 pr-2 text-gray-500">{{ $baris['code'] }}</td>
                            <td class="py-2 pr-2">{{ $baris['name'] }}</td>
                            <td class="py-2 text-right tabular-nums">{{ number_format($baris['balance'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="border-t border-gray-200 font-semibold dark:border-white/10">
                        <td class="py-2 pr-2" colspan="2">Subtotal {{ $kelompok['group'] }}</td>
                        <td class="py-2 text-right tabular-nums">{{ number_format($kelompok['subtotal'], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        @endforeach

        <h3 class="mt-8 text-sm font-semibold text-gray-950 dark:text-white">Ekuitas</h3>
        @foreach ($laporan['ekuitas'] as $kelompok)
            <p class="mt-3 text-sm font-medium text-gray-500">{{ $kelompok['group'] }}</p>
            <table class="mt-1 w-full text-sm">
                <tbody>
                    @foreach ($kelompok['rows'] as $baris)
                        <tr class="border-t border-gray-200 dark:border-white/10">
                            <td class="py-2 pr-2 text-gray-500">{{ $baris['code'] }}</td>
                            <td class="py-2 pr-2">{{ $baris['name'] }}</td>
                            <td class="py-2 text-right tabular-nums">{{ number_format($baris['balance'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="border-t border-gray-200 font-semibold dark:border-white/10">
                        <td class="py-2 pr-2" colspan="2">Subtotal {{ $kelompok['group'] }}</td>
                        <td class="py-2 text-right tabular-nums">{{ number_format($kelompok['subtotal'], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        @endforeach
        <table class="mt-4 w-full text-sm">
            <tbody>
                <tr class="border-t border-gray-200 dark:border-white/10">
                    <td class="py-2 pr-2">Laba berjalan</td>
                    <td class="py-2 text-right tabular-nums">{{ number_format($laporan['laba_berjalan'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
        <p class="mt-4 flex justify-between border-t-2 border-gray-950 pt-2 text-sm font-bold dark:border-white">
            <span>Total Kewajiban dan Ekuitas</span>
            <span class="tabular-nums">{{ number_format($laporan['total_kewajiban_ekuitas'], 0, ',', '.') }}</span>
        </p>

        <p class="mt-4 text-sm {{ $laporan['seimbang'] ? 'text-green-600' : 'text-red-600' }}">
            {{ $laporan['seimbang'] ? 'Neraca seimbang.' : 'Neraca TIDAK seimbang, periksa jurnal yang sudah diposting.' }}
        </p>
    </div>
@endif
