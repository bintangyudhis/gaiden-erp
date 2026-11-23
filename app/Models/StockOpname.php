<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\LogsActivity;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use LogicException;

class StockOpname extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'OPN';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_COMPLETED = 'selesai';

    public const STATUS_CANCELLED = 'dibatalkan';

    protected $fillable = [
        'number',
        'warehouse_id',
        'branch_id',
        'counted_by_id',
        'date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function countedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    /** Opname yang sudah selesai atau dibatalkan tidak bisa diubah lagi. */
    public function isDecided(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }

    /**
     * Selesaikan opname: sesuaikan stok tiap item ke jumlah hasil
     * hitung fisik dan catat mutasi opname per item yang berubah.
     * Stok sistem dibaca ulang saat penyelesaian, jadi perubahan stok
     * yang terjadi selama opname masih draft tetap tercatat benar.
     * Semua perubahan dalam satu transaksi.
     */
    public function complete(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Opname stok yang sudah selesai atau dibatalkan tidak bisa diselesaikan lagi.');
        }

        DB::transaction(function (): void {
            $opname = $this->fresh();

            foreach ($opname->items as $item) {
                $stock = StockService::stockFor($item->product, $opname->warehouse);
                $before = (float) $stock->quantity;
                $diff = round((float) $item->counted_qty - $before, 2);

                if ($diff > 0) {
                    StockService::increase(
                        $item->product,
                        $opname->warehouse,
                        $diff,
                        StockMovement::TYPE_OPNAME,
                        'StockOpname',
                        $opname->number,
                    );
                } elseif ($diff < 0) {
                    StockService::decrease(
                        $item->product,
                        $opname->warehouse,
                        abs($diff),
                        StockMovement::TYPE_OPNAME,
                        'StockOpname',
                        $opname->number,
                    );
                }

                $item->update(['system_qty' => $before]);
            }

            $opname->update(['status' => self::STATUS_COMPLETED]);
        });
    }

    public function cancel(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Opname stok yang sudah selesai atau dibatalkan tidak bisa dibatalkan lagi.');
        }

        $this->update(['status' => self::STATUS_CANCELLED]);
    }
}
