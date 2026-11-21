<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class PurchaseOrder extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'PO';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SENT = 'dikirim';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    public const STATUS_CANCELLED = 'dibatalkan';

    public const STATUS_COMPLETED = 'selesai';

    protected $fillable = [
        'number',
        'contact_id',
        'branch_id',
        'warehouse_id',
        'date',
        'expected_date',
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
            'expected_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
        ];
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
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function purchaseInvoices(): HasMany
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    /** Purchase order yang sudah selesai atau dibatalkan tidak bisa diubah lagi. */
    public function isDecided(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }

    /** Setujui purchase order dan buat penerimaan barang dari baris item yang sama. */
    public function approve(): GoodsReceipt
    {
        if ($this->isDecided()) {
            throw new LogicException('Purchase order yang sudah selesai atau dibatalkan tidak bisa disetujui lagi.');
        }

        if ($this->status === self::STATUS_APPROVED) {
            throw new LogicException('Purchase order ini sudah disetujui.');
        }

        if ($this->status === self::STATUS_REJECTED) {
            throw new LogicException('Purchase order yang sudah ditolak tidak bisa disetujui lagi.');
        }

        $this->update(['status' => self::STATUS_APPROVED]);

        $receipt = GoodsReceipt::create([
            'number' => GoodsReceipt::generateNumber(GoodsReceipt::DOCUMENT_PREFIX),
            'purchase_order_id' => $this->id,
            'contact_id' => $this->contact_id,
            'branch_id' => $this->branch_id,
            'warehouse_id' => $this->warehouse_id,
            'date' => today(),
            'status' => GoodsReceipt::STATUS_DRAFT,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'tax' => $this->tax,
            'total' => $this->total,
            'notes' => $this->notes,
        ]);

        foreach ($this->items as $item) {
            GoodsReceiptItem::create([
                'goods_receipt_id' => $receipt->id,
                'product_id' => $item->product_id,
                'qty' => $item->qty,
                'unit_price' => $item->unit_price,
                'discount' => $item->discount,
                'subtotal' => $item->subtotal,
            ]);
        }

        return $receipt;
    }

    public function reject(): void
    {
        if (! in_array($this->status, [self::STATUS_DRAFT, self::STATUS_SENT], true)) {
            throw new LogicException('Hanya purchase order draft atau terkirim yang bisa ditolak.');
        }

        $this->update(['status' => self::STATUS_REJECTED]);
    }

    public function cancel(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Purchase order yang sudah selesai atau dibatalkan tidak bisa dibatalkan lagi.');
        }

        $this->update(['status' => self::STATUS_CANCELLED]);
    }
}
