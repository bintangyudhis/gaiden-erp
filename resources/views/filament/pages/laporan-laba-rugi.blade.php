@if ($laporan)
    <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">
            Laporan Laba Rugi
            {{ \Carbon\Carbon::parse($laporan['from'])->format('d F Y') }}
            sampai
            {{ \Carbon\Carbon::parse($laporan['to'])->format('d F Y') }}
        </h2>

        <h3 class="mt-6 text-sm font-semibold text-gray-950 dark:text-white">Pendapatan</h3>
        <table class="mt-1 w-full text-sm">
            <tbody>
                @forelse ($laporan['pendapatan'] as $baris)
                    <tr class="border-t border-gray-200 dark:border-white/10">
                        <td class="py-2 pr-2 text-gray-500">{{ $baris['code'] }}</td>
                        <td class="py-2 pr-2">{{ $baris['name'] }}</td>
                        <td class="py-2 text-right tabular-nums">{{ number_format($baris['amount'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-gray-200 dark:border-white/10">
                        <td class="py-2 text-gray-500" colspan="3">Belum ada pendapatan pada periode ini.</td>
                    </tr>
                @endforelse
                <tr class="border-t border-gray-200 font-semibold dark:border-white/10">
                    <td class="py-2 pr-2" colspan="2">Total Pendapatan</td>
                    <td class="py-2 text-right tabular-nums">{{ number_format($laporan['total_pendapatan'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <h3 class="mt-8 text-sm font-semibold text-gray-950 dark:text-white">Beban</h3>
        <table class="mt-1 w-full text-sm">
            <tbody>
                @forelse ($laporan['beban'] as $baris)
                    <tr class="border-t border-gray-200 dark:border-white/10">
                        <td class="py-2 pr-2 text-gray-500">{{ $baris['code'] }}</td>
                        <td class="py-2 pr-2">{{ $baris['name'] }}</td>
                        <td class="py-2 text-right tabular-nums">{{ number_format($baris['amount'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-gray-200 dark:border-white/10">
                        <td class="py-2 text-gray-500" colspan="3">Belum ada beban pada periode ini.</td>
                    </tr>
                @endforelse
                <tr class="border-t border-gray-200 font-semibold dark:border-white/10">
                    <td class="py-2 pr-2" colspan="2">Total Beban</td>
                    <td class="py-2 text-right tabular-nums">{{ number_format($laporan['total_beban'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <p class="mt-6 flex justify-between border-t-2 border-gray-950 pt-2 text-sm font-bold dark:border-white">
            <span>{{ $laporan['laba_bersih'] >= 0 ? 'Laba Bersih' : 'Rugi Bersih' }}</span>
            <span class="tabular-nums">{{ number_format($laporan['laba_bersih'], 0, ',', '.') }}</span>
        </p>
    </div>
@endif
