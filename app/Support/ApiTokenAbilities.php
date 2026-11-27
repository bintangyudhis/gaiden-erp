<?php

namespace App\Support;

class ApiTokenAbilities
{
    public const BACA_PRODUK = 'produk:baca';

    public const BACA_KONTAK = 'kontak:baca';

    public const BACA_KARYAWAN = 'karyawan:baca';

    public const BACA_PENJUALAN = 'penjualan:baca';

    public const BACA_PEMBELIAN = 'pembelian:baca';

    public const BACA_STOK = 'stok:baca';

    public const BACA_AKUNTANSI = 'akuntansi:baca';

    public const BACA_CRM = 'crm:baca';

    public const TULIS_CRM = 'crm:tulis';

    public const BACA_HR = 'hr:baca';

    public static function all(): array
    {
        return [
            self::BACA_PRODUK,
            self::BACA_KONTAK,
            self::BACA_KARYAWAN,
            self::BACA_PENJUALAN,
            self::BACA_PEMBELIAN,
            self::BACA_STOK,
            self::BACA_AKUNTANSI,
            self::BACA_CRM,
            self::TULIS_CRM,
            self::BACA_HR,
        ];
    }

    public static function labels(): array
    {
        return [
            self::BACA_PRODUK => 'Baca produk',
            self::BACA_KONTAK => 'Baca kontak',
            self::BACA_KARYAWAN => 'Baca karyawan',
            self::BACA_PENJUALAN => 'Baca penjualan',
            self::BACA_PEMBELIAN => 'Baca pembelian',
            self::BACA_STOK => 'Baca stok',
            self::BACA_AKUNTANSI => 'Baca akuntansi',
            self::BACA_CRM => 'Baca CRM',
            self::TULIS_CRM => 'Tulis CRM (buat dan ubah lead)',
            self::BACA_HR => 'Baca HR (absensi, cuti, penggajian)',
        ];
    }

    public static function isValid(array $abilities): bool
    {
        foreach ($abilities as $ability) {
            if (! in_array($ability, self::all(), true)) {
                return false;
            }
        }

        return true;
    }
}
