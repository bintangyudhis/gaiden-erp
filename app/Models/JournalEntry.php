<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use LogicException;

class JournalEntry extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'JRN';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_POSTED = 'diposting';

    public const STATUS_CANCELLED = 'dibatalkan';

    protected $fillable = [
        'number',
        'date',
        'description',
        'reference_type',
        'reference_number',
        'status',
        'created_by_id',
        'posted_by_id',
        'posted_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'posted_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by_id');
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    /** Jurnal yang sudah diposting atau dibatalkan tidak bisa diubah lagi. */
    public function isDecided(): bool
    {
        return in_array($this->status, [self::STATUS_POSTED, self::STATUS_CANCELLED], true);
    }

    public function totalDebit(): float
    {
        return round((float) $this->lines()->sum('debit'), 2);
    }

    public function totalCredit(): float
    {
        return round((float) $this->lines()->sum('credit'), 2);
    }

    /** Jurnal seimbang bila total debit sama dengan total kredit dan di atas nol. */
    public function isBalanced(): bool
    {
        return $this->totalDebit() > 0 && $this->totalDebit() === $this->totalCredit();
    }

    /**
     * Posting jurnal: kunci jurnal dan catat siapa yang memposting.
     * Hanya jurnal draft yang seimbang yang boleh diposting, karena
     * saldo buku besar dihitung dari jurnal yang sudah diposting saja.
     */
    public function post(?User $user = null): void
    {
        if ($this->status !== self::STATUS_DRAFT) {
            throw new LogicException('Hanya jurnal draft yang bisa diposting.');
        }

        if (! $this->isBalanced()) {
            throw new LogicException('Jurnal tidak seimbang: total debit harus sama dengan total kredit.');
        }

        DB::transaction(function () use ($user): void {
            $this->update([
                'status' => self::STATUS_POSTED,
                'posted_by_id' => $user?->id ?? auth()->id(),
                'posted_at' => now(),
            ]);
        });
    }

    public function cancel(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Jurnal yang sudah diposting atau dibatalkan tidak bisa dibatalkan lagi.');
        }

        $this->update(['status' => self::STATUS_CANCELLED]);
    }
}
