<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class LeaveRequest extends Model
{
    use HasFactory;
    use LogsActivity;

    public const STATUS_PENDING = 'diajukan';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'reason',
        'status',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Jumlah hari cuti, tanggal mulai dan selesai ikut dihitung. */
    public function totalDays(): int
    {
        return $this->start_date->diffInDays($this->end_date) + 1;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function approve(User $by): void
    {
        $this->decide(self::STATUS_APPROVED, $by);
    }

    public function reject(User $by): void
    {
        $this->decide(self::STATUS_REJECTED, $by);
    }

    protected function decide(string $status, User $by): void
    {
        if (! $this->isPending()) {
            throw new LogicException('Pengajuan cuti yang sudah diputuskan tidak bisa diubah.');
        }

        $this->update([
            'status' => $status,
            'approved_by' => $by->id,
            'approved_at' => now(),
        ]);
    }
}
