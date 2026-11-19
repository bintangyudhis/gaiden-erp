<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class SalesOrder extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'SO';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_CONFIRMED = 'dikonfirmasi';

    public const STATUS_SHIPPED = 'dikirim';

    public const STATUS_COMPLETED = 'selesai';

    public const STATUS_CANCELLED = 'dibatalkan';

    protected $fillable = [
        'number',
        'quotation_id',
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

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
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
        return $this->hasMany(SalesOrderItem::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class);
    }

    /** Order yang sudah selesai atau dibatalkan tidak bisa diubah lagi. */
    public function isDecided(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }

    /** Konfirmasi order dan buat invoice dari baris item yang sama. */
    public function confirm(): SalesInvoice
    {
        if ($this->isDecided()) {
            throw new LogicException('Sales order yang sudah selesai atau dibatalkan tidak bisa dikonfirmasi lagi.');
        }

        if ($this->status === self::STATUS_CONFIRMED || $this->status === self::STATUS_SHIPPED) {
            throw new LogicException('Sales order ini sudah dikonfirmasi.');
        }

        $this->update(['status' => self::STATUS_CONFIRMED]);

        $invoice = SalesInvoice::create([
            'number' => SalesInvoice::generateNumber(SalesInvoice::DOCUMENT_PREFIX),
            'sales_order_id' => $this->id,
            'contact_id' => $this->contact_id,
            'branch_id' => $this->branch_id,
            'warehouse_id' => $this->warehouse_id,
            'date' => today(),
            'due_date' => today()->addDays(14),
            'status' => SalesInvoice::STATUS_DRAFT,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'tax' => $this->tax,
            'total' => $this->total,
            'notes' => $this->notes,
        ]);

        foreach ($this->items as $item) {
            SalesInvoiceItem::create([
                'sales_invoice_id' => $invoice->id,
                'product_id' => $item->product_id,
                'qty' => $item->qty,
                'unit_price' => $item->unit_price,
                'discount' => $item->discount,
                'subtotal' => $item->subtotal,
            ]);
        }

        return $invoice;
    }

    public function cancel(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Sales order yang sudah selesai atau dibatalkan tidak bisa dibatalkan lagi.');
        }

        $this->update(['status' => self::STATUS_CANCELLED]);
    }
}
