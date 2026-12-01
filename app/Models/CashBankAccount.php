<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashBankAccount extends Model
{
    use HasFactory;
    use LogsActivity;

    public const TYPE_KAS = 'kas';

    public const TYPE_BANK = 'bank';

    protected $fillable = [
        'account_id',
        'name',
        'type',
        'bank_name',
        'account_number',
        'opening_balance',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** Akun buku besar (bagan akun) yang menjadi pasangan rekening ini. */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CashBankTransaction::class);
    }

    /** Label jenis rekening untuk tabel dan form. */
    public function typeLabel(): string
    {
        return $this->type === self::TYPE_BANK ? 'Bank' : 'Kas';
    }

    /**
     * Saldo berjalan: saldo awal ditambah semua penerimaan dan
     * dikurangi semua pengeluaran yang tercatat di rekening ini.
     */
    public function balance(): float
    {
        $masuk = (float) $this->transactions()
            ->where('type', CashBankTransaction::TYPE_IN)
            ->sum('amount');
        $keluar = (float) $this->transactions()
            ->where('type', CashBankTransaction::TYPE_OUT)
            ->sum('amount');

        return round((float) $this->opening_balance + $masuk - $keluar, 2);
    }
}
