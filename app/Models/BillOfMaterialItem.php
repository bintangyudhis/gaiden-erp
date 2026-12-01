<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillOfMaterialItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'bill_of_material_id',
        'product_id',
        'quantity',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }

    public function billOfMaterial(): BelongsTo
    {
        return $this->belongsTo(BillOfMaterial::class);
    }

    /** Produk bahan atau komponen yang dipakai. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Perkiraan biaya baris ini dari harga beli komponen. */
    public function lineCost(): float
    {
        return round((float) $this->quantity * (float) $this->product->purchase_price, 2);
    }
}
