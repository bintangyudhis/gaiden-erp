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

class SalesInvoice extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'INV';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SENT = 'terkirim';

    public const STATUS_PAID = 'lunas';

    public const STATUS_CANCELLED = 'dibatalkan';

    protected $fillable = [
        'number',
        'sales_order_id',
        'contact_id',
        'branch_id',
        'warehouse_id',
        'date',
        'due_date',
        'status',
        'subtotal',
        'discount',
        'tax',
        'total',
        'paid_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }

    /** Invoice lunas atau dibatalkan tidak bisa diubah lagi. */
    public function isDecided(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_CANCELLED], true);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    /** Invoice yang belum lunas dan belum dibatalkan masih menjadi piutang. */
    public function isOutstanding(): bool
    {
        return ! $this->isDecided();
    }

    /**
     * Tandai invoice lunas dan kurangi stok tiap item dari gudang
     * invoice, karena barang dianggap sudah keluar. Semua perubahan
     * dalam satu transaksi.
     */
    public function markAsPaid(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Invoice yang sudah lunas atau dibatalkan tidak bisa ditandai lunas lagi.');
        }

        DB::transaction(function (): void {
            $invoice = $this->fresh();

            $invoice->update([
                'status' => self::STATUS_PAID,
                'paid_at' => now(),
            ]);

            // Dokumen tanpa gudang tidak mengubah stok, karena stok
            // dicatat per produk per gudang.
            if ($invoice->warehouse) {
                foreach ($invoice->items as $item) {
                    StockService::decrease(
                        $item->product,
                        $invoice->warehouse,
                        (float) $item->qty,
                        StockMovement::TYPE_OUT,
                        'SalesInvoice',
                        $invoice->number,
                    );
                }
            }
        });
    }
}
