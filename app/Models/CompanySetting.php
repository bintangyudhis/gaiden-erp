<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
    ];

    public const TYPE_TEXT = 'text';

    public const TYPE_NUMBER = 'number';

    public const TYPE_BOOLEAN = 'boolean';

    /**
     * Ambil nilai pengaturan berdasarkan kunci. Kembalikan nilai
     * bawaan bila kunci belum pernah disimpan.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        return match ($setting->type) {
            self::TYPE_NUMBER => is_numeric($setting->value) ? $setting->value + 0 : $default,
            self::TYPE_BOOLEAN => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            default => $setting->value,
        };
    }

    /**
     * Simpan nilai pengaturan. Tipe ditentukan dari nilai yang
     * diberikan bila kunci belum ada.
     */
    public static function set(string $key, mixed $value, string $group = 'perusahaan'): static
    {
        $type = match (true) {
            is_bool($value) => self::TYPE_BOOLEAN,
            is_numeric($value) => self::TYPE_NUMBER,
            default => self::TYPE_TEXT,
        };

        return static::updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
                'type' => $type,
            ]
        );
    }
}
