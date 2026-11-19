<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Quotation extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'QTN';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SENT = 'dikirim';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    public const STATUS_EXPIRED = 'kedaluwarsa';

    protected $fillable = [
        'number',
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
        return $this->hasMany(QuotationItem::class);
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }

    /** Penawaran yang sudah disetujui, ditolak, atau kedaluwarsa tidak bisa diubah lagi. */
    public function isDecided(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_EXPIRED], true);
    }

    /** Setujui penawaran dan buat sales order dari baris item yang sama. */
    public function approve(): SalesOrder
    {
        if ($this->isDecided()) {
            throw new LogicException('Penawaran yang sudah diputuskan tidak bisa disetujui lagi.');
        }

        $this->update(['status' => self::STATUS_APPROVED]);

        $order = SalesOrder::create([
            'number' => SalesOrder::generateNumber(SalesOrder::DOCUMENT_PREFIX),
            'quotation_id' => $this->id,
            'contact_id' => $this->contact_id,
            'branch_id' => $this->branch_id,
            'warehouse_id' => $this->warehouse_id,
            'date' => today(),
            'status' => SalesOrder::STATUS_DRAFT,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'tax' => $this->tax,
            'total' => $this->total,
            'notes' => $this->notes,
        ]);

        foreach ($this->items as $item) {
            SalesOrderItem::create([
                'sales_order_id' => $order->id,
                'product_id' => $item->product_id,
                'qty' => $item->qty,
                'unit_price' => $item->unit_price,
                'discount' => $item->discount,
                'subtotal' => $item->subtotal,
            ]);
        }

        return $order;
    }

    public function reject(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Penawaran yang sudah diputuskan tidak bisa ditolak lagi.');
        }

        $this->update(['status' => self::STATUS_REJECTED]);
    }
}
