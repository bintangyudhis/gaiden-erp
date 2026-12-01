<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashBankTransaction extends Model
{
    use HasFactory;
    use LogsActivity;

    public const TYPE_IN = 'masuk';

    public const TYPE_OUT = 'keluar';

    protected $fillable = [
        'cash_bank_account_id',
        'counter_account_id',
        'journal_entry_id',
        'created_by_id',
        'date',
        'type',
        'amount',
        'description',
        'reference_number',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function cashBankAccount(): BelongsTo
    {
        return $this->belongsTo(CashBankAccount::class);
    }

    /** Akun lawan di buku besar, misalnya pendapatan atau beban. */
    public function counterAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'counter_account_id');
    }

    /** Jurnal yang terbentuk otomatis saat transaksi dicatat. */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /** Label jenis transaksi untuk tabel. */
    public function typeLabel(): string
    {
        return $this->type === self::TYPE_IN ? 'Masuk' : 'Keluar';
    }

    /** Pengaruh transaksi ke saldo rekeningnya: masuk positif, keluar negatif. */
    public function signedAmount(): float
    {
        return $this->type === self::TYPE_IN
            ? round((float) $this->amount, 2)
            : round(-(float) $this->amount, 2);
    }
}
