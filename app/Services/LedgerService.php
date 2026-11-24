<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class LedgerService
{
    /**
     * Buku besar satu akun dalam rentang tanggal: saldo awal, semua
     * baris jurnal yang sudah diposting, dan saldo akhir berjalan.
     * Jurnal draft tidak masuk buku besar.
     */
    public static function ledger(Account $account, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $posted = JournalEntryLine::query()
            ->where('account_id', $account->id)
            ->whereHas('journalEntry', fn ($query) => $query->where('status', JournalEntry::STATUS_POSTED))
            ->with(['journalEntry:id,number,date,description'])
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->orderBy('journal_entries.date')
            ->orderBy('journal_entries.id')
            ->select('journal_entry_lines.*');

        if ($from) {
            $posted->whereDate('journal_entries.date', '>=', $from->toDateString());
        }

        if ($to) {
            $posted->whereDate('journal_entries.date', '<=', $to->toDateString());
        }

        $lines = $posted->get();

        $opening = 0;

        if ($from) {
            $opening = self::balanceBefore($account, $from);
        }

        $running = $opening;
        $entries = [];

        foreach ($lines as $line) {
            $running = $account->normal_balance === Account::NORMAL_DEBIT
                ? $running + (float) $line->debit - (float) $line->credit
                : $running + (float) $line->credit - (float) $line->debit;

            $entries[] = [
                'date' => $line->journalEntry->date->toDateString(),
                'number' => $line->journalEntry->number,
                'description' => $line->description ?? $line->journalEntry->description,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
                'balance' => round($running, 2),
            ];
        }

        return [
            'account' => $account,
            'opening_balance' => round($opening, 2),
            'entries' => $entries,
            'closing_balance' => round($running, 2),
        ];
    }

    /** Saldo akun sebelum tanggal tertentu, dari jurnal yang sudah diposting. */
    public static function balanceBefore(Account $account, Carbon $date): float
    {
        $totals = JournalEntryLine::query()
            ->where('account_id', $account->id)
            ->whereHas('journalEntry', fn ($query) => $query
                ->where('status', JournalEntry::STATUS_POSTED)
                ->whereDate('date', '<', $date->toDateString()))
            ->selectRaw('COALESCE(SUM(debit), 0) as debit, COALESCE(SUM(credit), 0) as credit')
            ->first();

        $debit = (float) ($totals->debit ?? 0);
        $credit = (float) ($totals->credit ?? 0);

        return $account->normal_balance === Account::NORMAL_DEBIT
            ? round($debit - $credit, 2)
            : round($credit - $debit, 2);
    }

    /**
     * Neraca saldo: semua akun aktif beserta total debit dan kredit
     * jurnal yang sudah diposting. Total debit dan total kredit yang
     * seimbang menandakan jurnal tercatat dengan benar.
     */
    public static function trialBalance(): Collection
    {
        $accounts = Account::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return $accounts->map(function (Account $account) {
            $totals = $account->postedTotals();

            return [
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'debit' => $totals['debit'],
                'credit' => $totals['credit'],
                'balance' => $account->balance(),
            ];
        });
    }

    /** Total debit dan kredit seluruh akun di neraca saldo. */
    public static function trialBalanceTotals(): array
    {
        $rows = self::trialBalance();

        return [
            'debit' => round($rows->sum('debit'), 2),
            'credit' => round($rows->sum('credit'), 2),
            'balanced' => round($rows->sum('debit'), 2) === round($rows->sum('credit'), 2),
        ];
    }
}
