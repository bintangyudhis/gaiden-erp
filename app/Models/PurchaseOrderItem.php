<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Services\PurchaseCalculator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'purchase_order_id',
        'product_id',
        'qty',
        'unit_price',
        'discount',
        'subtotal',
        'received_qty',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'received_qty' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PurchaseOrderItem $item): void {
            $item->subtotal = PurchaseCalculator::itemSubtotal((float) $item->qty, (float) $item->unit_price, (float) $item->discount);
        });
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
