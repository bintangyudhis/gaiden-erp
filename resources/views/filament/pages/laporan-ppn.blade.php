@if ($laporan)
    <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">
            Laporan PPN
            {{ \Carbon\Carbon::parse($laporan['dari'])->format('d F Y') }}
            sampai
            {{ \Carbon\Carbon::parse($laporan['sampai'])->format('d F Y') }}
        </h2>

        <p class="mt-2 text-sm text-gray-500">
            Angka dibaca dari kolom pajak invoice yang sudah diterbitkan dan retur yang sudah disetujui pada masa ini.
            Halaman ini hanya laporan, bukan penghitungan pajak baru dan tidak terhubung ke e-Faktur.
        </p>

        @foreach (['keluaran' => 'PPN Keluaran', 'masukan' => 'PPN Masukan'] as $kunci => $judul)
            <h3 class="mt-8 text-sm font-semibold text-gray-950 dark:text-white">{{ $judul }}</h3>
            <table class="mt-1 w-full text-sm">
                <tbody>
                    @forelse ($laporan[$kunci] as $baris)
                        <tr class="border-t border-gray-200 dark:border-white/10">
                            <td class="py-2 pr-2 text-gray-500">{{ \Carbon\Carbon::parse($baris['date'])->format('d/m/Y') }}</td>
                            <td class="py-2 pr-2 text-gray-500">{{ $baris['number'] }}</td>
                            <td class="py-2 pr-2">{{ $baris['jenis'] }}</td>
                            <td class="py-2 text-right tabular-nums">{{ number_format($baris['tax'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr class="border-t border-gray-200 dark:border-white/10">
                            <td class="py-2 text-gray-500" colspan="4">Tidak ada dokumen {{ $judul }} pada periode ini.</td>
                        </tr>
                    @endforelse
                    <tr class="border-t border-gray-200 font-semibold dark:border-white/10">
                        <td class="py-2 pr-2" colspan="3">Total {{ $judul }}</td>
                        <td class="py-2 text-right tabular-nums">{{ number_format($laporan['total_' . $kunci], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        @endforeach

        @if ($laporan['kurang_bayar'] > 0)
            <p class="mt-6 flex justify-between border-t-2 border-gray-950 pt-2 text-sm font-bold dark:border-white">
                <span>PPN Kurang Bayar</span>
                <span class="tabular-nums">{{ number_format($laporan['kurang_bayar'], 0, ',', '.') }}</span>
            </p>
        @else
            <p class="mt-6 flex justify-between border-t-2 border-gray-950 pt-2 text-sm font-bold dark:border-white">
                <span>PPN Lebih Bayar</span>
                <span class="tabular-nums">{{ number_format($laporan['lebih_bayar'], 0, ',', '.') }}</span>
            </p>
        @endif
    </div>
@endif
