<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use HasFactory;
    use LogsActivity;

    public const TYPE_ASSET = 'aset';

    public const TYPE_LIABILITY = 'kewajiban';

    public const TYPE_EQUITY = 'ekuitas';

    public const TYPE_REVENUE = 'pendapatan';

    public const TYPE_EXPENSE = 'beban';

    public const NORMAL_DEBIT = 'debit';

    public const NORMAL_CREDIT = 'kredit';

    /** Jenis akun dan saldo normalnya, mengikuti bagan akun standar. */
    public const TYPES = [
        self::TYPE_ASSET => self::NORMAL_DEBIT,
        self::TYPE_EXPENSE => self::NORMAL_DEBIT,
        self::TYPE_LIABILITY => self::NORMAL_CREDIT,
        self::TYPE_EQUITY => self::NORMAL_CREDIT,
        self::TYPE_REVENUE => self::NORMAL_CREDIT,
    ];

    protected $fillable = [
        'code',
        'name',
        'type',
        'parent_id',
        'normal_balance',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    /** Akun induk tidak boleh punya baris jurnal langsung, hanya anaknya. */
    public function isHeader(): bool
    {
        return $this->children()->exists();
    }

    /**
     * Saldo akun dari jurnal yang sudah diposting saja. Akun bersaldo
     * normal debit dihitung debit dikurangi kredit, sebaliknya untuk
     * akun bersaldo normal kredit.
     */
    public function balance(): float
    {
        $totals = $this->journalLines()
            ->whereHas('journalEntry', fn ($query) => $query->where('status', JournalEntry::STATUS_POSTED))
            ->selectRaw('COALESCE(SUM(debit), 0) as debit, COALESCE(SUM(credit), 0) as credit')
            ->first();

        $debit = (float) ($totals->debit ?? 0);
        $credit = (float) ($totals->credit ?? 0);

        return $this->normal_balance === self::NORMAL_DEBIT
            ? round($debit - $credit, 2)
            : round($credit - $debit, 2);
    }

    /** Saldo gabungan akun ini beserta seluruh akun turunannya. */
    public function balanceWithChildren(): float
    {
        $total = $this->balance();

        foreach ($this->children as $child) {
            $total += $child->balanceWithChildren();
        }

        return round($total, 2);
    }

    /** Total debit dan kredit jurnal yang sudah diposting pada akun ini. */
    public function postedTotals(): array
    {
        $totals = $this->journalLines()
            ->whereHas('journalEntry', fn ($query) => $query->where('status', JournalEntry::STATUS_POSTED))
            ->selectRaw('COALESCE(SUM(debit), 0) as debit, COALESCE(SUM(credit), 0) as credit')
            ->first();

        return [
            'debit' => round((float) ($totals->debit ?? 0), 2),
            'credit' => round((float) ($totals->credit ?? 0), 2),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Account $account): void {
            if (empty($account->normal_balance) && isset(self::TYPES[$account->type])) {
                $account->normal_balance = self::TYPES[$account->type];
            }
        });
    }
}
