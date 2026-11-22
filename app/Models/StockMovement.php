<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    public const TYPE_IN = 'masuk';

    public const TYPE_OUT = 'keluar';

    public const TYPE_TRANSFER_IN = 'pindah_masuk';

    public const TYPE_TRANSFER_OUT = 'pindah_keluar';

    public const TYPE_OPNAME = 'opname';

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'type',
        'quantity',
        'quantity_before',
        'quantity_after',
        'reference_type',
        'reference_number',
        'date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantity' => 'decimal:2',
            'quantity_before' => 'decimal:2',
            'quantity_after' => 'decimal:2',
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

    /** Label jenis mutasi untuk tabel dan API. */
    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_IN => 'Masuk',
            self::TYPE_OUT => 'Keluar',
            self::TYPE_TRANSFER_IN => 'Pindah Masuk',
            self::TYPE_TRANSFER_OUT => 'Pindah Keluar',
            self::TYPE_OPNAME => 'Opname',
            default => $this->type,
        };
    }
}
