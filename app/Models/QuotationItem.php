<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Services\SalesCalculator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'quotation_id',
        'product_id',
        'qty',
        'unit_price',
        'discount',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (QuotationItem $item): void {
            $item->subtotal = SalesCalculator::itemSubtotal((float) $item->qty, (float) $item->unit_price, (float) $item->discount);
        });
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
