<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'quantity',
        'min_quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'min_quantity' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /** Stok di bawah atau sama dengan batas minimum, perlu dipesan lagi. */
    public function isLow(): bool
    {
        return (float) $this->quantity <= (float) $this->min_quantity;
    }

    /** Stok minus berarti barang keluar sebelum stok tercatat, harus dikoreksi. */
    public function isNegative(): bool
    {
        return (float) $this->quantity < 0;
    }
}
