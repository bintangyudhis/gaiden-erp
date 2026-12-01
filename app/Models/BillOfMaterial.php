<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillOfMaterial extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'product_id',
        'name',
        'output_quantity',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'output_quantity' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** Produk jadi yang dihasilkan resep ini. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BillOfMaterialItem::class);
    }

    public function productionOrders(): HasMany
    {
        return $this->hasMany(ProductionOrder::class);
    }

    /**
     * Perkiraan biaya bahan untuk satu kali produksi penuh, dari
     * harga beli terakhir tiap komponen yang tercatat di master produk.
     */
    public function materialCost(): float
    {
        $total = 0.0;

        foreach ($this->items()->with('product')->get() as $item) {
            $total += (float) $item->quantity * (float) $item->product->purchase_price;
        }

        return round($total, 2);
    }

    /** Perkiraan biaya bahan per satu satuan produk jadi. */
    public function unitMaterialCost(): float
    {
        if ((float) $this->output_quantity <= 0) {
            return 0.0;
        }

        return round($this->materialCost() / (float) $this->output_quantity, 2);
    }
}
