<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'changes',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public const ACTION_CREATED = 'dibuat';

    public const ACTION_UPDATED = 'diubah';

    public const ACTION_DELETED = 'dihapus';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Catat satu aktivitas. Dipakai trait LogsActivity dan bisa
     * dipanggil langsung untuk kejadian di luar model.
     */
    public static function record(string $action, Model $subject, ?array $changes = null): static
    {
        return static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'subject_label' => $subject->getAttribute('name')
                ?? $subject->getAttribute('code')
                ?? '#'.$subject->getKey(),
            'changes' => $changes,
            'ip_address' => request()->ip(),
        ]);
    }
}
