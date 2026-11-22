<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\LogsActivity;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use LogicException;

class PurchaseReturn extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'RTB';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    protected $fillable = [
        'number',
        'purchase_invoice_id',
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

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class);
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
        return $this->hasMany(PurchaseReturnItem::class);
    }

    /** Retur yang sudah disetujui atau ditolak tidak bisa diubah lagi. */
    public function isDecided(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_REJECTED], true);
    }

    /**
     * Setujui retur dan kurangi stok tiap item dari gudang retur,
     * karena barang dikembalikan ke pemasok. Semua perubahan dalam
     * satu transaksi.
     */
    public function approve(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Retur pembelian yang sudah diputuskan tidak bisa disetujui lagi.');
        }

        DB::transaction(function (): void {
            $return = $this->fresh();

            $return->update(['status' => self::STATUS_APPROVED]);

            // Dokumen tanpa gudang tidak mengubah stok, karena stok
            // dicatat per produk per gudang.
            if ($return->warehouse) {
                foreach ($return->items as $item) {
                    StockService::decrease(
                        $item->product,
                        $return->warehouse,
                        (float) $item->qty,
                        StockMovement::TYPE_OUT,
                        'PurchaseReturn',
                        $return->number,
                    );
                }
            }
        });
    }

    public function reject(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Retur pembelian yang sudah diputuskan tidak bisa ditolak lagi.');
        }

        $this->update(['status' => self::STATUS_REJECTED]);
    }
}
