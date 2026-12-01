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

class ProductionOrder extends Model
{
    use HasDocumentNumber;
    use HasFactory;
    use LogsActivity;

    public const DOCUMENT_PREFIX = 'PRD';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_IN_PROGRESS = 'berlangsung';

    public const STATUS_FINISHED = 'selesai';

    public const STATUS_CANCELLED = 'dibatalkan';

    /** Jenis mutasi stok khusus produksi di kartu stok. */
    public const MOVEMENT_IN = StockMovement::TYPE_PRODUCTION_IN;

    public const MOVEMENT_OUT = StockMovement::TYPE_PRODUCTION_OUT;

    protected $fillable = [
        'number',
        'bill_of_material_id',
        'product_id',
        'warehouse_id',
        'created_by_id',
        'date',
        'quantity',
        'status',
        'finished_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantity' => 'decimal:2',
            'finished_at' => 'datetime',
        ];
    }

    public function billOfMaterial(): BelongsTo
    {
        return $this->belongsTo(BillOfMaterial::class);
    }

    /** Produk jadi yang diproduksi. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductionOrderItem::class);
    }

    /** Label status untuk tabel dan form. */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_IN_PROGRESS => 'Berlangsung',
            self::STATUS_FINISHED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->status,
        };
    }

    public function isFinished(): bool
    {
        return $this->status === self::STATUS_FINISHED;
    }

    /** Perintah yang sudah selesai atau dibatalkan tidak bisa berubah lagi. */
    public function isDecided(): bool
    {
        return in_array($this->status, [self::STATUS_FINISHED, self::STATUS_CANCELLED], true);
    }

    /**
     * Salin kebutuhan bahan dari BOM, diskalakan ke jumlah produksi:
     * kebutuhan = jumlah di BOM dikali jumlah order dibagi hasil
     * per satu kali produksi di BOM.
     */
    public function syncItemsFromBom(): void
    {
        DB::transaction(function (): void {
            $this->items()->delete();

            $output = (float) $this->billOfMaterial->output_quantity;
            $factor = $output > 0 ? (float) $this->quantity / $output : 0.0;

            foreach ($this->billOfMaterial->items as $bomItem) {
                $this->items()->create([
                    'product_id' => $bomItem->product_id,
                    'quantity' => round((float) $bomItem->quantity * $factor, 2),
                ]);
            }
        });
    }

    /** Mulai produksi: bahan belum keluar, stok baru bergerak saat selesai. */
    public function start(): void
    {
        if ($this->status !== self::STATUS_DRAFT) {
            throw new LogicException('Hanya perintah produksi draft yang bisa dimulai.');
        }

        $this->update(['status' => self::STATUS_IN_PROGRESS]);
    }

    /**
     * Selesaikan produksi: keluarkan semua bahan dari gudang dan
     * masukkan produk jadi, keduanya tercatat sebagai mutasi produksi
     * di kartu stok. Stok bahan boleh minus mengikuti aturan stok
     * modul inventaris, ditandai di dasbor untuk dikoreksi.
     */
    public function complete(): void
    {
        if (! in_array($this->status, [self::STATUS_DRAFT, self::STATUS_IN_PROGRESS], true)) {
            throw new LogicException('Perintah produksi yang sudah selesai atau dibatalkan tidak bisa diselesaikan lagi.');
        }

        if ($this->items()->count() === 0) {
            throw new LogicException('Perintah produksi belum punya baris kebutuhan bahan.');
        }

        DB::transaction(function (): void {
            foreach ($this->items as $item) {
                StockService::decrease(
                    $item->product,
                    $this->warehouse,
                    (float) $item->quantity,
                    self::MOVEMENT_OUT,
                    'Produksi',
                    $this->number,
                    'Bahan produksi '.$this->number,
                );
            }

            StockService::increase(
                $this->product,
                $this->warehouse,
                (float) $this->quantity,
                self::MOVEMENT_IN,
                'Produksi',
                $this->number,
                'Hasil produksi '.$this->number,
            );

            $this->update([
                'status' => self::STATUS_FINISHED,
                'finished_at' => now(),
            ]);
        });
    }

    public function cancel(): void
    {
        if ($this->isDecided()) {
            throw new LogicException('Perintah produksi yang sudah selesai atau dibatalkan tidak bisa dibatalkan lagi.');
        }

        $this->update(['status' => self::STATUS_CANCELLED]);
    }
}
