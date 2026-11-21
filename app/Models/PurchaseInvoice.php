<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class PurchaseInvoice extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'PIN';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SENT = 'terkirim';

    public const STATUS_PAID = 'lunas';

    public const STATUS_CANCELLED = 'dibatalkan';

    protected $fillable = [
        'number',
        'goods_receipt_id',
        'purchase_order_id',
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

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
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
        return $this->hasMany(PurchaseInvoiceItem::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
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

    /** Invoice yang belum lunas dan belum dibatalkan masih menjadi hutang. */
    public function isOutstanding(): bool
    {
        return ! $this->isDecided();
    }

    public function markAsPaid(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Invoice pembelian yang sudah lunas atau dibatalkan tidak bisa ditandai lunas lagi.');
        }

        $this->update([
            'status' => self::STATUS_PAID,
            'paid_at' => now(),
        ]);
    }

    /**
     * Buat invoice pembelian dari penerimaan barang yang sudah diterima,
     * dengan baris item yang sama. Satu penerimaan hanya punya satu invoice.
     */
    public static function createFromReceipt(GoodsReceipt $receipt): self
    {
        $existing = static::where('goods_receipt_id', $receipt->id)->first();

        if ($existing) {
            return $existing;
        }

        $invoice = static::create([
            'number' => static::generateNumber(static::DOCUMENT_PREFIX),
            'goods_receipt_id' => $receipt->id,
            'purchase_order_id' => $receipt->purchase_order_id,
            'contact_id' => $receipt->contact_id,
            'branch_id' => $receipt->branch_id,
            'warehouse_id' => $receipt->warehouse_id,
            'date' => today(),
            'due_date' => today()->addDays(14),
            'status' => static::STATUS_DRAFT,
            'subtotal' => $receipt->subtotal,
            'discount' => $receipt->discount,
            'tax' => $receipt->tax,
            'total' => $receipt->total,
            'notes' => $receipt->notes,
        ]);

        foreach ($receipt->items as $item) {
            PurchaseInvoiceItem::create([
                'purchase_invoice_id' => $invoice->id,
                'product_id' => $item->product_id,
                'qty' => $item->qty,
                'unit_price' => $item->unit_price,
                'discount' => $item->discount,
                'subtotal' => $item->subtotal,
            ]);
        }

        return $invoice;
    }
}
