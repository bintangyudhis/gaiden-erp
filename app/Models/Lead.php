<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    use HasFactory;
    use LogsActivity;

    public const SOURCE_WEBSITE = 'website';

    public const SOURCE_REFERRAL = 'referensi';

    public const SOURCE_EXHIBITION = 'pameran';

    public const SOURCE_PHONE = 'telepon';

    public const SOURCE_SOCIAL_MEDIA = 'media sosial';

    public const SOURCE_OTHER = 'lainnya';

    public const SOURCES = [
        self::SOURCE_WEBSITE,
        self::SOURCE_REFERRAL,
        self::SOURCE_EXHIBITION,
        self::SOURCE_PHONE,
        self::SOURCE_SOCIAL_MEDIA,
        self::SOURCE_OTHER,
    ];

    protected $fillable = [
        'name',
        'company',
        'email',
        'phone',
        'source',
        'estimated_value',
        'probability',
        'expected_close_date',
        'lead_stage_id',
        'assigned_to_id',
        'contact_id',
        'lost_reason_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'estimated_value' => 'decimal:2',
            'probability' => 'integer',
            'expected_close_date' => 'date',
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(LeadStage::class, 'lead_stage_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function lostReason(): BelongsTo
    {
        return $this->belongsTo(LostReason::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->orderByDesc('due_date')->orderByDesc('id');
    }

    public function isWon(): bool
    {
        return (bool) $this->stage?->is_won;
    }

    public function isLost(): bool
    {
        return (bool) $this->stage?->is_lost;
    }

    /** Lead sudah jadi pelanggan bila sudah terhubung ke kontak. */
    public function isConverted(): bool
    {
        return $this->contact_id !== null;
    }

    /** Lead masih aktif bila belum menang dan belum kalah. */
    public function isActive(): bool
    {
        return ! $this->isWon() && ! $this->isLost();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereHas('stage', fn (Builder $q) => $q->where('is_won', false)->where('is_lost', false));
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereHas('activities', function (Builder $q): void {
            $q->whereNull('completed_at')->whereDate('due_date', '<', today());
        });
    }
}
