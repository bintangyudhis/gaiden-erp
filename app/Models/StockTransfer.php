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

class StockTransfer extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'TRF';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_COMPLETED = 'selesai';

    public const STATUS_CANCELLED = 'dibatalkan';

    protected $fillable = [
        'number',
        'from_warehouse_id',
        'to_warehouse_id',
        'branch_id',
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

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class);
    }

    /** Transfer yang sudah selesai atau dibatalkan tidak bisa diubah lagi. */
    public function isDecided(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }

    /**
     * Selesaikan transfer: kurangi stok gudang asal dan tambah stok
     * gudang tujuan per item, lalu catat mutasi di kedua gudang.
     * Semua perubahan dalam satu transaksi, jadi gagal di tengah
     * berarti tidak ada stok yang berubah.
     */
    public function complete(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Transfer stok yang sudah selesai atau dibatalkan tidak bisa diselesaikan lagi.');
        }

        if ($this->from_warehouse_id === $this->to_warehouse_id) {
            throw new LogicException('Gudang asal dan gudang tujuan transfer harus berbeda.');
        }

        DB::transaction(function (): void {
            $transfer = $this->fresh();

            foreach ($transfer->items as $item) {
                StockService::decrease(
                    $item->product,
                    $transfer->fromWarehouse,
                    (float) $item->qty,
                    StockMovement::TYPE_TRANSFER_OUT,
                    'StockTransfer',
                    $transfer->number,
                );
                StockService::increase(
                    $item->product,
                    $transfer->toWarehouse,
                    (float) $item->qty,
                    StockMovement::TYPE_TRANSFER_IN,
                    'StockTransfer',
                    $transfer->number,
                );
            }

            $transfer->update(['status' => self::STATUS_COMPLETED]);
        });
    }

    public function cancel(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Transfer stok yang sudah selesai atau dibatalkan tidak bisa dibatalkan lagi.');
        }

        $this->update(['status' => self::STATUS_CANCELLED]);
    }
}
