<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeadStage extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'name',
        'color',
        'sort_order',
        'is_won',
        'is_lost',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_won' => 'boolean',
            'is_lost' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function isWon(): bool
    {
        return $this->is_won;
    }

    public function isLost(): bool
    {
        return $this->is_lost;
    }

    /** Tahap pipeline bawaan, mengikuti alur lead di Aureus ERP. */
    public static function defaultStages(): array
    {
        return [
            ['name' => 'Baru', 'color' => 'gray', 'sort_order' => 1, 'is_won' => false, 'is_lost' => false, 'is_default' => true],
            ['name' => 'Dihubungi', 'color' => 'info', 'sort_order' => 2, 'is_won' => false, 'is_lost' => false, 'is_default' => false],
            ['name' => 'Kualifikasi', 'color' => 'warning', 'sort_order' => 3, 'is_won' => false, 'is_lost' => false, 'is_default' => false],
            ['name' => 'Penawaran', 'color' => 'primary', 'sort_order' => 4, 'is_won' => false, 'is_lost' => false, 'is_default' => false],
            ['name' => 'Menang', 'color' => 'success', 'sort_order' => 5, 'is_won' => true, 'is_lost' => false, 'is_default' => false],
            ['name' => 'Kalah', 'color' => 'danger', 'sort_order' => 6, 'is_won' => false, 'is_lost' => true, 'is_default' => false],
        ];
    }
}
