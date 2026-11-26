<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LostReason extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /** Alasan kalah bawaan untuk perusahaan dagang. */
    public static function defaultReasons(): array
    {
        return [
            ['name' => 'Harga terlalu tinggi', 'description' => 'Calon pelanggan memilih penawaran yang lebih murah.'],
            ['name' => 'Memilih pesaing', 'description' => 'Calon pelanggan membeli dari pesaing.'],
            ['name' => 'Tidak ada anggaran', 'description' => 'Calon pelanggan menunda karena anggaran belum tersedia.'],
            ['name' => 'Tidak ada respons', 'description' => 'Calon pelanggan tidak lagi merespons setelah beberapa kali dihubungi.'],
            ['name' => 'Kebutuhan berubah', 'description' => 'Kebutuhan calon pelanggan berubah sehingga penawaran tidak lagi cocok.'],
        ];
    }
}
