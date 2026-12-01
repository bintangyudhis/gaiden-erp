<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'lihat data master',
            'buat data master',
            'ubah data master',
            'hapus data master',
            'lihat pengguna',
            'kelola pengguna',
            'kelola peran',
            'kelola pengaturan',
            'lihat log aktivitas',
            'kelola token api',
            'lihat hr',
            'buat hr',
            'ubah hr',
            'hapus hr',
            'setujui cuti',
            'kelola penggajian',
            'lihat penjualan',
            'buat penjualan',
            'ubah penjualan',
            'hapus penjualan',
            'setujui penawaran',
            'kelola invoice',
            'lihat pembelian',
            'buat pembelian',
            'ubah pembelian',
            'hapus pembelian',
            'setujui purchase order',
            'kelola penerimaan barang',
            'kelola invoice pembelian',
            'kelola retur pembelian',
            'lihat inventaris',
            'buat inventaris',
            'ubah inventaris',
            'hapus inventaris',
            'kelola transfer stok',
            'kelola opname stok',
            'lihat akuntansi',
            'buat akuntansi',
            'ubah akuntansi',
            'hapus akuntansi',
            'posting jurnal',
            'lihat crm',
            'buat crm',
            'ubah crm',
            'hapus crm',
            'konversi lead',
            'lihat kas bank',
            'buat kas bank',
            'ubah kas bank',
            'hapus kas bank',
            'lihat aset tetap',
            'buat aset tetap',
            'ubah aset tetap',
            'hapus aset tetap',
            'lihat produksi',
            'buat produksi',
            'ubah produksi',
            'hapus produksi',
            'selesaikan produksi',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $roles = [
            'Super Admin' => $permissions,
            'Admin' => $permissions,
            'Manajer' => [
                'lihat data master',
                'buat data master',
                'ubah data master',
                'lihat pengguna',
                'lihat log aktivitas',
                'lihat hr',
                'buat hr',
                'ubah hr',
                'setujui cuti',
                'kelola penggajian',
                'lihat penjualan',
                'buat penjualan',
                'ubah penjualan',
                'setujui penawaran',
                'kelola invoice',
                'lihat pembelian',
                'buat pembelian',
                'ubah pembelian',
                'setujui purchase order',
                'kelola penerimaan barang',
                'kelola invoice pembelian',
                'kelola retur pembelian',
                'lihat inventaris',
                'buat inventaris',
                'ubah inventaris',
                'kelola transfer stok',
                'kelola opname stok',
                'lihat akuntansi',
                'buat akuntansi',
                'ubah akuntansi',
                'posting jurnal',
                'lihat crm',
                'buat crm',
                'ubah crm',
                'konversi lead',
                'lihat kas bank',
                'buat kas bank',
                'ubah kas bank',
                'lihat aset tetap',
                'buat aset tetap',
                'ubah aset tetap',
                'lihat produksi',
                'buat produksi',
                'ubah produksi',
                'selesaikan produksi',
            ],
            'Staf' => [
                'lihat data master',
                'buat data master',
                'ubah data master',
                'lihat hr',
                'lihat penjualan',
                'lihat pembelian',
                'lihat inventaris',
                'lihat akuntansi',
                'lihat crm',
                'lihat kas bank',
                'lihat aset tetap',
                'lihat produksi',
            ],
            'Kasir' => [
                'lihat data master',
                'lihat penjualan',
                'buat penjualan',
                'lihat inventaris',
            ],
        ];

        foreach ($roles as $name => $rolePermissions) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web'])
                ->syncPermissions($rolePermissions);
        }

        $admin = User::where('email', 'admin@gaiden.local')->first();

        if ($admin) {
            $admin->assignRole('Super Admin');
        }
    }
}
