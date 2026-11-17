# Gaiden ERP

Sistem ERP perusahaan berbasis Laravel 13 dan FilamentPHP 5. Modul, tata letak,
fitur utama, dan pola tulisannya meniru Aureus ERP (github.com/aureuserp/aureuserp,
lisensi MIT), tetapi repo ini dibangun dari nol dan bukan fork. Repo ini privat
dan dipakai sebagai sistem pusat bisnis Yudhis.

## Apa itu Gaiden ERP

Gaiden ERP adalah aplikasi web untuk mengelola seluruh operasional perusahaan
dalam satu tempat: karyawan dan gaji, stok dan gudang, penjualan dan pembelian,
keuangan dan akuntansi, pelanggan, sampai laporan. Perusahaan kecil sampai
menengah bisa memakainya tanpa membeli lisensi ERP mahal. Semua modul tinggal
di satu panel admin yang sama, jadi data tidak tercecer di banyak aplikasi.

## Cara kerja bisnisnya

Perusahaan mencatat setiap kejadian bisnis sebagai dokumen di ERP. Barang masuk
dicatat lewat pembelian, barang keluar dicatat lewat penjualan, stok di gudang
berkurang dan bertambah mengikuti dokumen itu. Gaji dihitung dari data absensi
dan cuti karyawan. Uang masuk dan keluar dicatat di kas dan bank, lalu jurnal
akuntansi terbentuk dari dokumen penjualan, pembelian, dan pembayaran. Laporan
laba rugi, neraca, dan arus kas dibaca langsung dari jurnal tersebut. Alurnya
selalu sama: catat dokumen, periksa persetujuan, simpan, lalu laporan mengikuti
otomatis.

## Cara kerja websitenya

Aplikasi ini adalah panel admin Filament di alamat `/admin`. Pengguna masuk
dengan email dan kata sandi, lalu memilih modul dari menu samping. Setiap modul
berisi daftar data (tabel), formulir tambah dan ubah, serta halaman detail.
Peran dan izin mengatur modul apa saja yang boleh dibuka tiap pengguna. API di
`/api/v1` dipakai website lain (toko online, POS, website company) untuk membaca
dan mengirim data ke ERP. Selama masa pengerjaan, semua dijalankan lokal dan
tidak di-hosting. Penyambungan beneran dilakukan di tahap hosting akhir.

## Modul

Modul mengikuti Aureus ERP, dikelompokkan seperti ini:

| Kelompok | Modul | Keterangan |
| --- | --- | --- |
| Inti | Analitik, Keamanan, Pengaturan | Dasbor, peran dan izin, pengaturan sistem |
| Keuangan | Akuntansi, Faktur, Pembayaran | Jurnal, buku besar, neraca, laba rugi, arus kas |
| Operasional | Produk, Inventaris, Pembelian, Penjualan, Manufaktur, POS | Stok multi gudang, PO, SO, BOM, kasir |
| SDM | Karyawan, Rekrutmen, Cuti, Absensi | Data karyawan, jabatan, cuti, payroll |
| Pelanggan | Kontak, CRM, Mitra | Pelanggan, pemasok, leads, follow-up |
| Proyek | Proyek, Blog, Website | Perencanaan proyek dan konten |

Status pengerjaan: Hari 2 dari 14. Fondasi dan modul Master Data (cabang,
gudang, satuan, kategori produk, produk, kontak) sudah selesai di hari 1. Hari
2 menambah manajemen pengguna dan peran (Super Admin, Admin, Manajer, Staf,
Kasir) dengan izin per modul, halaman Pengaturan Perusahaan, dan Log Aktivitas
yang mencatat setiap pembuatan, perubahan, dan penghapusan data master. Modul
lain menyusul sesuai urutan rencana di bawah.

Rencana 14 hari: hari 1 sampai 3 fondasi dan master data, hari 4 sampai 6
penjualan dan pembelian, hari 7 sampai 9 inventaris dan akuntansi, hari 10
sampai 11 HR dan payroll, hari 12 CRM dan laporan, hari 13 API dan integrasi,
hari 14 audit menyeluruh dan README final.

## Pengguna, peran, dan log aktivitas

Setiap pengguna masuk dengan email dan kata sandi, lalu hanya membuka menu yang
diizinkan perannya. Peran bawaan: Super Admin (lolos semua pemeriksaan izin), Admin (memegang
semua izin yang ada), Manajer (lihat dan ubah data master, lihat pengguna dan
log), Staf (lihat, buat, dan ubah data master), Kasir (hanya lihat data
master). Peran dan izin bisa diubah dari menu Pengguna dan Peran di panel
admin.

Pengaturan perusahaan (nama, alamat, telepon, email, NPWP, mata uang, tarif
PPN) diisi dari menu Pengaturan, bagian Pengaturan Perusahaan. Tarif PPN bawaan
adalah 11 persen dan dipakai modul penjualan dan pembelian nanti.

Setiap pembuatan, perubahan, dan penghapusan data master tercatat di Log
Aktivitas (menu Keamanan) beserta pengguna, waktu, dan nilai lama serta baru
untuk perubahan. Log tidak bisa diubah atau dihapus dari panel.

- PHP 8.3 atau lebih baru, ekstensi: mbstring, curl, sqlite3 (dev), xml, zip, intl
- Composer 2.0 atau lebih baru
- Node.js 18 atau lebih baru dan NPM (untuk aset Tailwind)
- Database: SQLite untuk pengembangan lokal, MySQL 8.0+, MariaDB 10.6+, atau
  PostgreSQL 16+ untuk produksi
- Web server Apache 2.4+ atau Nginx 1.18+ untuk produksi

## Instalasi

```bash
git clone https://github.com/bintangyudhis/gaiden-erp.git
cd gaiden-erp
composer install
cp .env.example .env
php artisan key:generate
```

Atur database di `.env`. Bawaan memakai SQLite, jadi cukup pastikan berkas
`database/database.sqlite` ada. Untuk MySQL atau PostgreSQL, isi `DB_CONNECTION`,
`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.

```bash
php artisan migrate --seed
php artisan serve
```

Buka `http://localhost:8000/admin` dan masuk dengan akun admin dari seeder.
Akun demo seeder memakai kata sandi `password` dan wajib diganti setelah
instalasi pertama.

## Cara menghubungkan ke website lain

ERP adalah sistem pusat. Website lain terhubung lewat API memakai URL API dan
token. Agar terhubung, ERP dan website yang terhubung keduanya harus online.

1. Buat token API untuk website tersebut dari panel admin (menu Pengaturan,
   bagian API) setelah modul API selesai.
2. Di website lain, simpan URL dasar API (contoh: `https://erp.domainmu.id/api/v1`)
   dan tokennya sebagai environment variable, jangan ditulis di kode.
3. Kirim request dengan header `Authorization: Bearer <token>` dan
   `Accept: application/json`.
4. Endpoint baca data master: `GET /api/v1/produk` dan `GET /api/v1/kontak`.
   Endpoint tulis data menyusul bersama modul terkait.

Selama pengerjaan, integrasi dibangun dan diuji lokal dengan `php artisan serve`
dan token percobaan. Penyambungan ke website yang sudah online dilakukan di
tahap hosting akhir.

## Dependensi dan versi

| Dependensi | Versi |
| --- | --- |
| PHP | 8.3.6 |
| Laravel Framework | 13.42 |
| FilamentPHP | 5.11 |
| Livewire | 4.x |
| TailwindCSS | 4.x |
| Laravel Sanctum | 4.4 |
| spatie/laravel-permission | 8.5 |
| Laravel Tinker | 2.x (dev) |
| PHPUnit | 12.x (dev) |

## Keamanan

Jangan pernah commit berkas `.env` atau token apa pun. Kata sandi demo seeder
hanya untuk pengembangan lokal. Laporkan kerentanan keamanan lewat issue privat
di repo ini, jangan dibuka sebagai issue publik.

## Lisensi

Kode aplikasi ini milik pribadi dan tidak dilisensikan untuk publik. Referensi
desain dan modul mengikuti Aureus ERP yang berlisensi MIT.
