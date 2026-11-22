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

class SalesReturn extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'RTJ';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    protected $fillable = [
        'number',
        'sales_invoice_id',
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

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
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
        return $this->hasMany(SalesReturnItem::class);
    }

    /** Retur yang sudah disetujui atau ditolak tidak bisa diubah lagi. */
    public function isDecided(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_REJECTED], true);
    }

    /**
     * Setujui retur dan kembalikan stok tiap item ke gudang retur,
     * karena barang kembali dari pelanggan. Semua perubahan dalam
     * satu transaksi.
     */
    public function approve(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Retur yang sudah diputuskan tidak bisa disetujui lagi.');
        }

        DB::transaction(function (): void {
            $return = $this->fresh();

            $return->update(['status' => self::STATUS_APPROVED]);

            // Dokumen tanpa gudang tidak mengubah stok, karena stok
            // dicatat per produk per gudang.
            if ($return->warehouse) {
                foreach ($return->items as $item) {
                    StockService::increase(
                        $item->product,
                        $return->warehouse,
                        (float) $item->qty,
                        StockMovement::TYPE_IN,
                        'SalesReturn',
                        $return->number,
                    );
                }
            }
        });
    }

    public function reject(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Retur yang sudah diputuskan tidak bisa ditolak lagi.');
        }

        $this->update(['status' => self::STATUS_REJECTED]);
    }
}
