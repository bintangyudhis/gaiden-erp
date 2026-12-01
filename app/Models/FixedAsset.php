<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use LogicException;

class FixedAsset extends Model
{
    use HasFactory;
    use LogsActivity;

    public const CATEGORY_PERALATAN = 'peralatan';

    public const CATEGORY_KENDARAAN = 'kendaraan';

    public const CATEGORY_BANGUNAN = 'bangunan';

    public const CATEGORY_FURNITUR = 'furnitur';

    public const CATEGORIES = [
        self::CATEGORY_PERALATAN => 'Peralatan',
        self::CATEGORY_KENDARAAN => 'Kendaraan',
        self::CATEGORY_BANGUNAN => 'Bangunan',
        self::CATEGORY_FURNITUR => 'Furnitur',
    ];

    public const STATUS_ACTIVE = 'aktif';

    public const STATUS_INACTIVE = 'nonaktif';

    protected $fillable = [
        'code',
        'name',
        'category',
        'account_id',
        'accumulated_account_id',
        'expense_account_id',
        'acquisition_date',
        'acquisition_cost',
        'salvage_value',
        'useful_life_months',
        'status',
        'last_depreciation_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'acquisition_date' => 'date',
            'last_depreciation_date' => 'date',
            'acquisition_cost' => 'decimal:2',
            'salvage_value' => 'decimal:2',
            'useful_life_months' => 'integer',
        ];
    }

    /** Akun aset di bagan akun, misalnya Peralatan Kantor. */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** Akun kontra akumulasi penyusutan di bagan akun. */
    public function accumulatedAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'accumulated_account_id');
    }

    /** Akun beban penyusutan di bagan akun. */
    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'expense_account_id');
    }

    public function depreciations(): HasMany
    {
        return $this->hasMany(FixedAssetDepreciation::class);
    }

    /** Nilai yang disusutkan selama umur manfaat: harga perolehan dikurangi nilai sisa. */
    public function depreciableAmount(): float
    {
        return round((float) $this->acquisition_cost - (float) $this->salvage_value, 2);
    }

    /** Beban penyusutan per bulan dengan metode garis lurus. */
    public function monthlyDepreciation(): float
    {
        if ((int) $this->useful_life_months <= 0) {
            return 0.0;
        }

        return round($this->depreciableAmount() / (int) $this->useful_life_months, 2);
    }

    /** Total penyusutan yang sudah dibukukan dari catatan penyusutan. */
    public function accumulatedDepreciation(): float
    {
        return round((float) $this->depreciations()->sum('amount'), 2);
    }

    /** Nilai buku: harga perolehan dikurangi akumulasi penyusutan. */
    public function bookValue(): float
    {
        return round((float) $this->acquisition_cost - $this->accumulatedDepreciation(), 2);
    }

    /** Aset habis disusutkan bila akumulasinya mencapai nilai yang disusutkan. */
    public function isFullyDepreciated(): bool
    {
        return $this->accumulatedDepreciation() >= $this->depreciableAmount();
    }

    /**
     * Jumlah bulan penuh yang belum dibukukan sejak tanggal perolehan
     * atau pembukuan terakhir sampai akhir bulan berjalan. Penyusutan
     * dihitung per bulan penuh, mengikuti tutup buku bulanan.
     */
    public function pendingDepreciationMonths(?Carbon $until = null): int
    {
        if ($this->status !== self::STATUS_ACTIVE || $this->isFullyDepreciated()) {
            return 0;
        }

        $batas = ($until ?? today())->copy()->endOfMonth();
        $mulai = $this->last_depreciation_date
            ? $this->last_depreciation_date->copy()->startOfMonth()
            : $this->acquisition_date->copy()->startOfMonth();

        $months = (int) $mulai->diffInMonths($batas);

        $sudahDibukukan = (int) $this->depreciations()->sum('months');
        $sisaUmur = max(0, (int) $this->useful_life_months - $sudahDibukukan);

        return max(0, min($months, $sisaUmur));
    }

    /**
     * Bukukan penyusutan bulan-bulan yang tertunda: buat jurnal beban
     * penyusutan lawan akumulasi penyusutan, posting, dan catat
     * pembukuannya. Bulan terakhir umur manfaat menyerap sisa nilai
     * supaya akumulasi berhenti tepat di nilai yang disusutkan.
     */
    public function depreciate(?User $user = null, ?Carbon $until = null): ?FixedAssetDepreciation
    {
        $months = $this->pendingDepreciationMonths($until);

        if ($months <= 0) {
            return null;
        }

        if (! $this->accumulated_account_id || ! $this->expense_account_id) {
            throw new LogicException('Akun akumulasi penyusutan dan akun beban penyusutan harus diisi sebelum penyusutan dibukukan.');
        }

        $sisa = round($this->depreciableAmount() - $this->accumulatedDepreciation(), 2);
        $amount = (int) $this->depreciations()->sum('months') + $months >= (int) $this->useful_life_months
            ? $sisa
            : round($this->monthlyDepreciation() * $months, 2);
        $amount = min($amount, $sisa);

        if ($amount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($user, $until, $months, $amount) {
            $period = ($until ?? today())->copy()->endOfMonth();

            $entry = JournalEntry::create([
                // Nomor diisi eksplisit karena saat seeding model event
                // dimatikan oleh WithoutModelEvents di DatabaseSeeder.
                'number' => JournalEntry::generateNumber(JournalEntry::DOCUMENT_PREFIX),
                'date' => $period->toDateString(),
                'description' => 'Penyusutan '.$this->name.' ('.$this->code.') '.$months.' bulan',
                'reference_type' => 'Penyusutan Aset Tetap',
                'reference_number' => $this->code,
                'status' => JournalEntry::STATUS_DRAFT,
                'created_by_id' => $user?->id ?? auth()->id(),
            ]);

            $entry->lines()->createMany([
                ['account_id' => $this->expense_account_id, 'debit' => $amount, 'credit' => 0, 'description' => 'Beban penyusutan '.$this->name],
                ['account_id' => $this->accumulated_account_id, 'debit' => 0, 'credit' => $amount, 'description' => 'Akumulasi penyusutan '.$this->name],
            ]);

            $entry->post($user);

            $depreciation = $this->depreciations()->create([
                'journal_entry_id' => $entry->id,
                'period_date' => $period->toDateString(),
                'months' => $months,
                'amount' => $amount,
            ]);

            $this->update(['last_depreciation_date' => $period->toDateString()]);

            return $depreciation;
        });
    }
}
