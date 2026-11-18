<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;
    use LogsActivity;

    public const STATUS_PRESENT = 'hadir';

    public const STATUS_LATE = 'terlambat';

    public const STATUS_PERMIT = 'izin';

    public const STATUS_SICK = 'sakit';

    public const STATUS_ABSENT = 'alpa';

    /** Jam masuk kerja yang dipakai menilai keterlambatan. */
    public const WORK_START = '08:00:00';

    protected $fillable = [
        'employee_id',
        'date',
        'check_in',
        'check_out',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function isLate(): bool
    {
        if ($this->check_in === null) {
            return false;
        }

        return $this->check_in > self::WORK_START;
    }

    /** Menit kerja dari jam masuk sampai jam keluar, null bila belum lengkap. */
    public function workMinutes(): ?int
    {
        if ($this->check_in === null || $this->check_out === null) {
            return null;
        }

        return (int) Carbon::parse($this->check_in)
            ->diffInMinutes(Carbon::parse($this->check_out), true);
    }
}
