<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class FinancialReportService
{
    /**
     * Neraca per tanggal: aset lawan kewajiban ditambah ekuitas dan
     * laba berjalan. Hanya jurnal yang sudah diposting yang dihitung,
     * sama seperti buku besar dan neraca saldo.
     */
    public static function neraca(?Carbon $perTanggal = null): array
    {
        $tanggal = ($perTanggal ?? today())->copy()->startOfDay();
        $batas = $tanggal->copy()->addDay();

        $aset = self::kelompokSaldo([Account::TYPE_ASSET], $batas);
        $kewajiban = self::kelompokSaldo([Account::TYPE_LIABILITY], $batas);
        $ekuitas = self::kelompokSaldo([Account::TYPE_EQUITY], $batas);

        $totalAset = round($aset->sum('subtotal'), 2);
        $totalKewajiban = round($kewajiban->sum('subtotal'), 2);
        $totalEkuitas = round($ekuitas->sum('subtotal'), 2);
        $labaBerjalan = self::labaBerjalanSampai($batas);

        $totalKewajibanEkuitas = round($totalKewajiban + $totalEkuitas + $labaBerjalan, 2);

        return [
            'date' => $tanggal->toDateString(),
            'aset' => $aset->values()->all(),
            'total_aset' => $totalAset,
            'kewajiban' => $kewajiban->values()->all(),
            'total_kewajiban' => $totalKewajiban,
            'ekuitas' => $ekuitas->values()->all(),
            'total_ekuitas' => $totalEkuitas,
            'laba_berjalan' => $labaBerjalan,
            'total_kewajiban_ekuitas' => $totalKewajibanEkuitas,
            'seimbang' => $totalAset === $totalKewajibanEkuitas,
        ];
    }

    /**
     * Laba rugi satu periode: total pendapatan dikurangi total beban.
     * Hanya mutasi jurnal yang sudah diposting di dalam periode.
     */
    public static function labaRugi(?Carbon $from = null, ?Carbon $to = null): array
    {
        $mulai = ($from ?? today()->copy()->startOfMonth())->copy()->startOfDay();
        $akhir = ($to ?? today())->copy()->endOfDay();

        $gerakan = self::gerakanPeriode($mulai, $akhir);

        $pendapatan = self::barisLabaRugi(Account::TYPE_REVENUE, $gerakan);
        $beban = self::barisLabaRugi(Account::TYPE_EXPENSE, $gerakan);

        $totalPendapatan = round($pendapatan->sum('amount'), 2);
        $totalBeban = round($beban->sum('amount'), 2);

        return [
            'from' => $mulai->toDateString(),
            'to' => $akhir->toDateString(),
            'pendapatan' => $pendapatan->values()->all(),
            'total_pendapatan' => $totalPendapatan,
            'beban' => $beban->values()->all(),
            'total_beban' => $totalBeban,
            'laba_bersih' => round($totalPendapatan - $totalBeban, 2),
        ];
    }

    /**
     * Arus kas satu periode: mutasi akun kas dan bank (kode 11xx dan
     * 12xx) dari jurnal yang sudah diposting, dikelompokkan jadi
     * operasi, investasi, dan pendanaan menurut lawan terbesar tiap
     * jurnal. Pindah kas antar akun kas sendiri tidak dihitung karena
     * total kas tidak berubah.
     */
    public static function arusKas(?Carbon $from = null, ?Carbon $to = null): array
    {
        $mulai = ($from ?? today()->copy()->startOfMonth())->copy()->startOfDay();
        $akhir = ($to ?? today())->copy()->endOfDay();

        $kas = self::akunKas();
        $kasIds = $kas->pluck('id')->all();

        $saldoAwal = round($kas->sum(fn (Account $account) => LedgerService::balanceBefore($account, $mulai)), 2);

        $operasi = [];
        $investasi = [];
        $pendanaan = [];

        $barisKas = JournalEntryLine::query()
            ->whereIn('account_id', $kasIds)
            ->whereHas('journalEntry', fn ($query) => $query
                ->where('status', JournalEntry::STATUS_POSTED)
                ->whereDate('date', '>=', $mulai->toDateString())
                ->whereDate('date', '<=', $akhir->toDateString()))
            ->with(['journalEntry:id,number,date,description', 'journalEntry.lines:id,journal_entry_id,account_id,debit,credit', 'journalEntry.lines.account:id,code,type'])
            ->orderBy('id')
            ->get();

        foreach ($barisKas as $baris) {
            $jumlah = round((float) $baris->debit - (float) $baris->credit, 2);

            $kategori = self::kategoriArusKas($baris, $kasIds);

            if ($kategori === null) {
                continue;
            }

            $item = [
                'date' => $baris->journalEntry->date->toDateString(),
                'number' => $baris->journalEntry->number,
                'description' => $baris->description ?? $baris->journalEntry->description,
                'amount' => $jumlah,
            ];

            match ($kategori) {
                'investasi' => $investasi[] = $item,
                'pendanaan' => $pendanaan[] = $item,
                default => $operasi[] = $item,
            };
        }

        $totalOperasi = round(array_sum(array_column($operasi, 'amount')), 2);
        $totalInvestasi = round(array_sum(array_column($investasi, 'amount')), 2);
        $totalPendanaan = round(array_sum(array_column($pendanaan, 'amount')), 2);
        $arusBersih = round($totalOperasi + $totalInvestasi + $totalPendanaan, 2);
        $saldoAkhir = round($saldoAwal + $arusBersih, 2);

        $saldoAkhirAkun = round($kas->sum(fn (Account $account) => LedgerService::balanceBefore($account, $akhir->copy()->addDay())), 2);

        return [
            'from' => $mulai->toDateString(),
            'to' => $akhir->toDateString(),
            'saldo_awal' => $saldoAwal,
            'operasi' => $operasi,
            'total_operasi' => $totalOperasi,
            'investasi' => $investasi,
            'total_investasi' => $totalInvestasi,
            'pendanaan' => $pendanaan,
            'total_pendanaan' => $totalPendanaan,
            'arus_bersih' => $arusBersih,
            'saldo_akhir' => $saldoAkhir,
            'saldo_akhir_akun' => $saldoAkhirAkun,
            'cocok' => $saldoAkhir === $saldoAkhirAkun,
        ];
    }

    /** Akun kas dan bank aktif: kode 11xx dan 12xx yang tidak punya anak. */
    protected static function akunKas(): Collection
    {
        return Account::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->where('code', 'like', '11%')->orWhere('code', 'like', '12%'))
            ->withCount('children')
            ->orderBy('code')
            ->get()
            ->filter(fn (Account $account) => $account->children_count === 0);
    }

    /**
     * Kelompok arus kas satu baris kas menurut lawan terbesar di
     * jurnal yang sama. Lawan berupa aset tetap berarti investasi,
     * lawan berupa ekuitas berarti pendanaan, sisanya operasi.
     * Null bila semua lawan juga akun kas (pindah kas internal).
     */
    protected static function kategoriArusKas(JournalEntryLine $baris, array $kasIds): ?string
    {
        $lawan = $baris->journalEntry->lines
            ->filter(fn (JournalEntryLine $line) => ! in_array($line->account_id, $kasIds, true))
            ->sortByDesc(fn (JournalEntryLine $line) => abs((float) $line->debit - (float) $line->credit))
            ->first();

        if (! $lawan || ! $lawan->account) {
            return null;
        }

        if (str_starts_with($lawan->account->code, '15')) {
            return 'investasi';
        }

        if ($lawan->account->type === Account::TYPE_EQUITY) {
            return 'pendanaan';
        }

        return 'operasi';
    }

    /** Laba berjalan sampai tanggal batas: pendapatan dikurangi beban. */
    protected static function labaBerjalanSampai(Carbon $batas): float
    {
        $pendapatan = self::totalSaldoJenis([Account::TYPE_REVENUE], $batas);
        $beban = self::totalSaldoJenis([Account::TYPE_EXPENSE], $batas);

        return round($pendapatan - $beban, 2);
    }

    /** Total saldo semua akun aktif satu jenis sampai tanggal batas. */
    protected static function totalSaldoJenis(array $types, Carbon $batas): float
    {
        return Account::query()
            ->where('is_active', true)
            ->whereIn('type', $types)
            ->get()
            ->sum(fn (Account $account) => LedgerService::balanceBefore($account, $batas));
    }

    /**
     * Saldo akun daun satu jenis, dikelompokkan di bawah akun induknya.
     * Akun induk hanya pengelompok dan tidak punya saldo sendiri.
     */
    protected static function kelompokSaldo(array $types, Carbon $batas): Collection
    {
        $akun = Account::query()
            ->where('is_active', true)
            ->whereIn('type', $types)
            ->with('parent:id,code,name')
            ->withCount('children')
            ->orderBy('code')
            ->get()
            ->filter(fn (Account $account) => $account->children_count === 0);

        return $akun
            ->map(function (Account $account) use ($batas) {
                return [
                    'group' => $account->parent?->name ?? $account->name,
                    'code' => $account->code,
                    'name' => $account->name,
                    'balance' => LedgerService::balanceBefore($account, $batas),
                ];
            })
            ->groupBy('group')
            ->map(fn (Collection $rows, string $group) => [
                'group' => $group,
                'rows' => $rows->values()->all(),
                'subtotal' => round($rows->sum('balance'), 2),
            ]);
    }

    /** Mutasi debit dan kredit tiap akun dalam periode, jurnal posted saja. */
    protected static function gerakanPeriode(Carbon $from, Carbon $to): Collection
    {
        return JournalEntryLine::query()
            ->whereHas('journalEntry', fn ($query) => $query
                ->where('status', JournalEntry::STATUS_POSTED)
                ->whereDate('date', '>=', $from->toDateString())
                ->whereDate('date', '<=', $to->toDateString()))
            ->selectRaw('account_id, COALESCE(SUM(debit), 0) as debit, COALESCE(SUM(credit), 0) as credit')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');
    }

    /** Baris laba rugi satu jenis akun: hanya akun yang bergerak. */
    protected static function barisLabaRugi(string $type, Collection $gerakan): Collection
    {
        return Account::query()
            ->where('is_active', true)
            ->where('type', $type)
            ->orderBy('code')
            ->get()
            ->map(function (Account $account) use ($gerakan, $type) {
                $row = $gerakan->get($account->id);
                $debit = (float) ($row->debit ?? 0);
                $kredit = (float) ($row->credit ?? 0);

                $amount = $type === Account::TYPE_REVENUE
                    ? $kredit - $debit
                    : $debit - $kredit;

                return [
                    'code' => $account->code,
                    'name' => $account->name,
                    'amount' => round($amount, 2),
                ];
            })
            ->filter(fn (array $row) => $row['amount'] !== 0.0);
    }
}
