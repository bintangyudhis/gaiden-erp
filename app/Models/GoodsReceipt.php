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
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class GoodsReceipt extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'GRN';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_RECEIVED = 'diterima';

    public const STATUS_CANCELLED = 'dibatalkan';

    protected $fillable = [
        'number',
        'purchase_order_id',
        'contact_id',
        'branch_id',
        'warehouse_id',
        'date',
        'status',
        'subtotal',
        'discount',
        'tax',
        'total',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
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
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function purchaseInvoice(): HasOne
    {
        return $this->hasOne(PurchaseInvoice::class);
    }

    /** Penerimaan yang sudah diterima atau dibatalkan tidak bisa diubah lagi. */
    public function isDecided(): bool
    {
        return in_array($this->status, [self::STATUS_RECEIVED, self::STATUS_CANCELLED], true);
    }

    public function isReceived(): bool
    {
        return $this->status === self::STATUS_RECEIVED;
    }

    /**
     * Tandai barang sudah diterima di gudang, buat invoice pembelian
     * dari penerimaan ini, lalu tambah stok tiap item ke gudang
     * penerimaan. Invoice menjadi hutang ke pemasok sampai lunas.
     * Semua perubahan dalam satu transaksi.
     */
    public function receive(): PurchaseInvoice
    {
        if ($this->isDecided()) {
            throw new LogicException('Penerimaan barang yang sudah diterima atau dibatalkan tidak bisa diterima lagi.');
        }

        return DB::transaction(function () {
            $receipt = $this->fresh();

            $receipt->update(['status' => self::STATUS_RECEIVED]);

            $invoice = PurchaseInvoice::createFromReceipt($receipt->fresh());

            // Dokumen tanpa gudang tidak mengubah stok, karena stok
            // dicatat per produk per gudang.
            if ($receipt->warehouse) {
                foreach ($receipt->items as $item) {
                    StockService::increase(
                        $item->product,
                        $receipt->warehouse,
                        (float) $item->qty,
                        StockMovement::TYPE_IN,
                        'GoodsReceipt',
                        $receipt->number,
                    );
                }
            }

            return $invoice;
        });
    }

    public function cancel(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Penerimaan barang yang sudah diterima atau dibatalkan tidak bisa dibatalkan lagi.');
        }

        $this->update(['status' => self::STATUS_CANCELLED]);
    }
}
