<?php

namespace App\Models\Concerns;

trait HasDocumentNumber
{
    /**
     * Nomor dokumen otomatis, contoh: QTN-202611-0001.
     * Urutan dihitung dari dokumen yang sudah ada di bulan berjalan.
     */
    public static function generateNumber(string $prefix): string
    {
        $yearMonth = now()->format('Ym');
        $count = static::where('number', 'like', $prefix.'-'.$yearMonth.'-%')->count();

        return sprintf('%s-%s-%04d', $prefix, $yearMonth, $count + 1);
    }

    protected static function bootHasDocumentNumber(): void
    {
        static::creating(function ($model): void {
            if (empty($model->number)) {
                $model->number = static::generateNumber(static::DOCUMENT_PREFIX);
            }
        });
    }
}
