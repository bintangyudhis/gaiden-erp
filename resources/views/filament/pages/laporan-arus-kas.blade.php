@if ($laporan)
    <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">
            Laporan Arus Kas
            {{ \Carbon\Carbon::parse($laporan['from'])->format('d F Y') }}
            sampai
            {{ \Carbon\Carbon::parse($laporan['to'])->format('d F Y') }}
        </h2>

        <p class="mt-4 flex justify-between text-sm">
            <span class="text-gray-500">Saldo kas awal periode</span>
            <span class="tabular-nums">{{ number_format($laporan['saldo_awal'], 0, ',', '.') }}</span>
        </p>

        @foreach (['operasi' => 'Arus Kas dari Aktivitas Operasi', 'investasi' => 'Arus Kas dari Aktivitas Investasi', 'pendanaan' => 'Arus Kas dari Aktivitas Pendanaan'] as $kunci => $judul)
            <h3 class="mt-8 text-sm font-semibold text-gray-950 dark:text-white">{{ $judul }}</h3>
            <table class="mt-1 w-full text-sm">
                <tbody>
                    @forelse ($laporan[$kunci] as $baris)
                        <tr class="border-t border-gray-200 dark:border-white/10">
                            <td class="py-2 pr-2 text-gray-500">{{ \Carbon\Carbon::parse($baris['date'])->format('d/m/Y') }}</td>
                            <td class="py-2 pr-2 text-gray-500">{{ $baris['number'] }}</td>
                            <td class="py-2 pr-2">{{ $baris['description'] }}</td>
                            <td class="py-2 text-right tabular-nums">{{ number_format($baris['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr class="border-t border-gray-200 dark:border-white/10">
                            <td class="py-2 text-gray-500" colspan="4">Tidak ada arus kas {{ $kunci }} pada periode ini.</td>
                        </tr>
                    @endforelse
                    <tr class="border-t border-gray-200 font-semibold dark:border-white/10">
                        <td class="py-2 pr-2" colspan="3">Total {{ $judul }}</td>
                        <td class="py-2 text-right tabular-nums">{{ number_format($laporan['total_' . $kunci], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        @endforeach

        <p class="mt-6 flex justify-between border-t border-gray-200 pt-2 text-sm font-semibold dark:border-white/10">
            <span>Arus kas bersih</span>
            <span class="tabular-nums">{{ number_format($laporan['arus_bersih'], 0, ',', '.') }}</span>
        </p>
        <p class="mt-4 flex justify-between border-t-2 border-gray-950 pt-2 text-sm font-bold dark:border-white">
            <span>Saldo kas akhir periode</span>
            <span class="tabular-nums">{{ number_format($laporan['saldo_akhir'], 0, ',', '.') }}</span>
        </p>

        <p class="mt-4 text-sm {{ $laporan['cocok'] ? 'text-green-600' : 'text-red-600' }}">
            {{ $laporan['cocok'] ? 'Saldo akhir cocok dengan saldo akun kas dan bank.' : 'Saldo akhir TIDAK cocok dengan saldo akun kas dan bank, periksa jurnal yang sudah diposting.' }}
        </p>
    </div>
@endif
