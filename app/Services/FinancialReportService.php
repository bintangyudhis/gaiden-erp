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
