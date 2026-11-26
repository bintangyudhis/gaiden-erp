<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadActivity extends Model
{
    use HasFactory;
    use LogsActivity;

    public const TYPE_CALL = 'telepon';

    public const TYPE_EMAIL = 'email';

    public const TYPE_MEETING = 'pertemuan';

    public const TYPE_WHATSAPP = 'whatsapp';

    public const TYPE_NOTE = 'catatan';

    public const TYPES = [
        self::TYPE_CALL,
        self::TYPE_EMAIL,
        self::TYPE_MEETING,
        self::TYPE_WHATSAPP,
        self::TYPE_NOTE,
    ];

    protected $fillable = [
        'lead_id',
        'type',
        'subject',
        'description',
        'due_date',
        'completed_at',
        'created_by_id',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /** Tindak lanjut sudah lewat tenggat bila belum selesai dan tanggalnya sudah lewat. */
    public function isOverdue(): bool
    {
        return ! $this->isCompleted() && $this->due_date !== null && $this->due_date->isPast();
    }

    public function complete(): void
    {
        if ($this->isCompleted()) {
            return;
        }

        $this->update(['completed_at' => now()]);
    }
}
