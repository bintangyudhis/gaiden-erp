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

## Tampilan

Tangkapan layar panel admin dengan data demo dari seeder:

Halaman masuk:

![Halaman masuk Gaiden ERP](docs/screenshots/login.png)

Dasbor berisi ringkasan karyawan, stok, dan aktivitas terbaru:

![Dasbor Gaiden ERP](docs/screenshots/dashboard.png)

Daftar produk di modul Master Data:

![Daftar produk Gaiden ERP](docs/screenshots/produk.png)

Daftar invoice di modul Penjualan:

![Daftar invoice penjualan Gaiden ERP](docs/screenshots/penjualan.png)

Laporan neraca di modul Akuntansi:

![Laporan neraca Gaiden ERP](docs/screenshots/laporan.png)

Daftar lead di modul CRM:

![Daftar lead CRM Gaiden ERP](docs/screenshots/crm.png)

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

Status pengerjaan: Hari 13 dari 14. Fondasi dan modul Master Data (cabang,
gudang, satuan, kategori produk, produk, kontak) sudah selesai di hari 1. Hari
2 menambah manajemen pengguna dan peran (Super Admin, Admin, Manajer, Staf,
Kasir) dengan izin per modul, halaman Pengaturan Perusahaan, dan Log Aktivitas
yang mencatat setiap pembuatan, perubahan, dan penghapusan data master. Hari 3
membangun modul HR dan Payroll (departemen, jabatan, karyawan, absensi, cuti,
penggajian) karena modul ini hanya bergantung pada fondasi yang sudah selesai.
Hari 4 membangun modul Penjualan (penawaran, sales order, invoice, retur).
Hari 5 membangun modul Pembelian bagian pertama (purchase order dan
penerimaan barang). Hari 6 menyelesaikan modul Pembelian: penerimaan yang
ditandai diterima otomatis membuat invoice pembelian (hutang ke pemasok),
invoice bisa ditandai lunas, dan retur pembelian bisa disetujui atau ditolak.
Hari 7 membangun modul Inventaris bagian pertama: stok per produk per gudang
dengan batas minimum, mutasi stok yang mencatat stok sebelum dan sesudah tiap
perubahan, dan transfer stok antar gudang. Sejak hari ini stok berubah otomatis:
penerimaan barang yang ditandai diterima menambah stok, invoice penjualan yang
ditandai lunas mengurangi stok, retur penjualan yang disetujui mengembalikan
stok, dan retur pembelian yang disetujui mengurangi stok.
Hari 8 membangun modul Inventaris bagian kedua: opname stok untuk menyesuaikan
stok sistem ke hasil hitung fisik, dan peringatan stok minimum yang menampilkan
produk menipis atau minus di satu tempat.
Hari 9 membangun modul Akuntansi bagian pertama: bagan akun standar perusahaan
dagang (29 akun: aset, kewajiban, ekuitas, pendapatan, beban), jurnal umum
dengan validasi debit sama dengan kredit, posting jurnal yang mengunci jurnal,
serta buku besar dan neraca saldo yang dihitung dari jurnal yang sudah
diposting saja.
Hari 10 membangun modul Akuntansi bagian kedua: laporan keuangan dari jurnal
yang sudah diposting, yaitu neraca dengan penanda seimbang, laba rugi per
periode, dan arus kas operasi, investasi, dan pendanaan dengan pencocokan
saldo akhir ke saldo akun kas dan bank, ketiganya tersedia di panel admin
dan lewat API. Hari ini juga memperbaiki halaman Pengaturan Perusahaan yang
tampil kosong karena formulirnya tidak disematkan di konten halaman.
Hari 11 membangun modul CRM mengikuti Aureus ERP: lead dengan pipeline enam
tahap (Baru, Dihubungi, Kualifikasi, Penawaran, Menang, Kalah), tindak lanjut
(telepon, email, pertemuan, WhatsApp, catatan) dengan penanda lewat tenggat,
alasan kalah yang wajib diisi saat lead kalah, dan konversi lead menjadi
pelanggan yang membuat kontak baru, memindahkan lead ke tahap Menang, dan
mencatat aktivitasnya, ketiganya tersedia di panel admin dan lewat API.
Hari 12 membangun API dan integrasi mengikuti arsitektur sistem pusat:
manajemen Token API di panel admin (menu Pengaturan, bagian Token API) untuk
membuat token per website dengan kemampuan per modul dan mencabutnya, token
hanya ditampilkan sekali saat dibuat dan disimpan terhash; kemampuan token
ditegakkan di semua endpoint API v1 (token tanpa kemampuan yang sesuai
menjawab 403, token yang dicabut menjawab 401); batas laju 60 request per
menit per pengguna atau alamat IP dengan header `X-RateLimit-Limit` dan
`X-RateLimit-Remaining`; endpoint baca baru untuk absensi, cuti, dan
penggajian, penawaran dan sales order beserta detailnya, dan detail purchase
order; serta panduan integrasi lengkap di bagian Cara menghubungkan ke
website lain (tabel endpoint dan kemampuan, contoh curl dan PHP, format
respons, paginasi, filter, dan kode status).
Hari 13 adalah audit menyeluruh atas semua modul. Sapuan keamanan menemukan
dua celah dan keduanya diperbaiki hari ini: otorisasi lihat satu data dan
hapus massal di panel admin yang sebelumnya lolos tanpa memeriksa izin peran
(sekarang dikunci ke izin yang sama dengan lihat daftar dan hapus, termasuk
resource pengguna, peran, log aktivitas, mutasi stok, dan peringatan stok),
serta parameter per_page API yang sebelumnya tanpa batas (sekarang dibatasi
maksimal 100 baris per halaman). Audit dependensi menemukan 7 advisory pada
league/csv dan komponen Symfony 7.4, semuanya sudah diperbarui ke versi
tambalan sehingga composer audit kini bersih. Pemeriksaan lain lolos: tidak
ada secret di histori git, hanya .env.example yang terlacak, seluruh 46 izin
peran terpasang, API tanpa token menjawab 401, tamu diarahkan ke halaman
login, dan tabel panel tidak mengalami N+1 (10 produk hanya memicu satu query
per relasi). Tes naik menjadi 327 tes dengan 945 asersi, semuanya lolos.
Hari 14 menutup proyek. Factory dibuat untuk semua 45 model sehingga data uji
bisa dibuat lewat `Model::factory()->create()` (tes factory 44 tes, 88 asersi,
semuanya lolos). Sapuan keamanan akhir tidak menemukan temuan baru: histori
git bersih dari secret, `composer audit` bersih, seluruh endpoint API baca
memakai eager loading dan paginasi maksimal 100 baris, dan kelima endpoint
tulis CRM memvalidasi input. Proyek Gaiden ERP selesai sesuai rencana 14 hari.

Rencana 14 hari: hari 1 sampai 2 fondasi dan master data, hari 3 HR dan
payroll, hari 4 sampai 6 penjualan dan pembelian, hari 7 sampai 9 inventaris
dan akuntansi, hari 10 sampai 11 CRM dan laporan, hari 12 API dan integrasi,
hari 13 audit menyeluruh, hari 14 README final dan penutup.

Yang belum dibangun dalam 14 hari ini: modul produksi (BOM dan work order),
aset tetap, perpajakan (PPN), dan kas/bank. Keempatnya masuk daftar lanjut
bila ERP dilanjutkan; modul yang sudah ada (master data, HR, penjualan,
pembelian, inventaris, akuntansi, CRM, laporan, dan API) sudah lengkap dan
teruji.

## Lanjutan: Kas/Bank, PPN, Aset Tetap, dan Produksi

Di luar rencana 14 hari, keempat modul yang tertunda akhirnya dibangun
sebagai lanjutan, mengikuti pola modul yang sudah ada (resource panel,
izin peran, factory, dan tes fitur). Tes naik menjadi 367 tes dengan
1066 asersi, semuanya lolos.

Kas dan bank: rekening kas dan bank dihubungkan ke akun kas atau bank di
bagan akun. Setiap transaksi masuk atau keluar dicatat lewat satu layanan
yang sekaligus membuat dan memposting jurnal pasangannya, jadi saldo
rekening di modul ini selalu sama dengan saldo buku besar akun
pasangannya. Transaksi yang sudah tercatat tidak bisa diubah atau
dihapus karena jurnalnya sudah terkunci; koreksi dilakukan dengan
transaksi lawan. Saldo awal rekening diisi saat rekening dibuat.

Laporan PPN: halaman laporan di grup Akuntansi yang membaca kolom pajak
invoice penjualan dan pembelian yang sudah diterbitkan (terkirim dan
lunas) dalam satu masa, dikurangi pajak retur yang sudah disetujui.
Hasilnya adalah rincian dokumen PPN keluaran dan PPN masukan beserta
selisih kurang bayar atau lebih bayar. Halaman ini murni laporan: tidak
ada penghitungan pajak baru di luar kolom pajak invoice yang sudah ada,
dan tidak ada integrasi e-Faktur.

Aset tetap: daftar aset dengan kategori, harga perolehan, nilai sisa,
dan umur manfaat. Penyusutan garis lurus dihitung per bulan penuh dan
dibukukan dari tombol Bukukan Penyusutan di tabel aset: jurnal beban
penyusutan lawan akumulasi penyusutan dibuat dan diposting, lalu nilai
buku aset turun. Bulan terakhir umur manfaat menyerap sisa nilai
sehingga akumulasi berhenti tepat di harga perolehan dikurangi nilai
sisa. Akun aset, akun akumulasi, dan akun beban dipilih per aset dari
bagan akun.

Produksi: bill of material (BOM) berisi resep satu produk jadi, yaitu
bahan dan jumlahnya untuk satu kali produksi beserta hasil keluarannya,
dan perkiraan biaya bahan dihitung dari harga beli komponen. Perintah
produksi menyalin kebutuhan bahan dari BOM dengan skala sesuai jumlah
yang diproduksi. Saat perintah diselesaikan, bahan dikeluarkan dari
stok gudang dan produk jadi dimasukkan, keduanya tercatat sebagai
mutasi produksi di kartu stok. Perintah yang sudah selesai atau
dibatalkan terkunci dan tidak bisa diubah lagi.

Perbaikan kecil yang ikut dalam lanjutan ini: urutan seeder di
DatabaseSeeder ditukar sehingga pengguna admin dibuat sebelum
RolePermissionSeeder memasangkan perannya. Sebelumnya admin hasil
instalasi baru tidak mendapat peran apa pun dan semua halaman panel
menolaknya dengan 403.

## Modul HR dan Payroll

Menu HR di panel admin berisi Departemen, Jabatan, Karyawan, Absensi, Jenis
Cuti, Pengajuan Cuti, dan Penggajian. Urutan pengisiannya: buat departemen
dulu, lalu jabatan di dalam departemen itu, lalu karyawan dengan cabang,
departemen, jabatan, tanggal masuk, dan gaji pokok. Satu karyawan bisa
dihubungkan ke satu akun pengguna, supaya nanti ia bisa masuk panel dengan
perannya sendiri.

Absensi mencatat satu baris per karyawan per hari: jam masuk, jam keluar, dan
status (hadir, terlambat, izin, sakit, alpa). Jam masuk kerja adalah 08:00;
masuk sesudah itu dihitung terlambat. Karyawan yang sama tidak bisa punya dua
baris absensi di tanggal yang sama.

Cuti diajukan lewat Pengajuan Cuti: pilih karyawan, jenis cuti, tanggal mulai
dan selesai, lalu tulis alasan. Jumlah hari dihitung otomatis termasuk tanggal
mulai dan selesai. Pengajuan yang masih berstatus diajukan bisa disetujui atau
ditolak dari tabel oleh pengguna yang punya izin `setujui cuti`; pengajuan yang
sudah diputuskan tidak bisa diubah lagi. Jenis cuti (misalnya Cuti Tahunan 12
hari, Cuti Sakit 12 hari, Cuti Melahirkan 90 hari) diatur di menu Jenis Cuti.

Penggajian dihitung per karyawan per periode (format `YYYY-MM`, contoh
`2026-11`). Rumusnya gaji pokok + tunjangan - potongan, dan hasilnya tidak
pernah negatif. Slip gaji yang sudah final bisa ditandai dibayar. Endpoint
`GET /api/v1/karyawan` menampilkan daftar karyawan aktif untuk website lain,
bisa dicari berdasarkan nama atau NIK dan disaring per departemen.

## Modul Penjualan

Menu Penjualan di panel admin berisi Penawaran, Sales Order, Invoice
Penjualan, dan Retur Penjualan. Cara kerja bisnisnya mengikuti alur jual
biasa: penawaran dibuat untuk pelanggan, kalau pelanggan setuju penawaran
disetujui dan berubah jadi sales order, order yang dikonfirmasi berubah jadi
invoice, dan invoice yang sudah dibayar pelanggan ditandai lunas. Retur dibuat
dari invoice yang barangnya dikembalikan pelanggan, lalu disetujui atau
ditolak.

Setiap dokumen punya nomor otomatis (penawaran `QTN-YYYYMM-0001`, order
`SO-YYYYMM-0001`, invoice `INV-YYYYMM-0001`, retur `RTJ-YYYYMM-0001`),
pelanggan, cabang, gudang, tanggal, dan catatan. Baris item diisi produk,
jumlah, harga satuan, dan diskon; subtotal tiap baris dihitung otomatis.
Total dokumen dihitung dari subtotal dikurangi diskon lalu ditambah PPN 11
persen, dan total tidak pernah negatif. Invoice yang belum lunas dihitung
sebagai piutang berjalan di dasbor.

Cara pakai di panel: buka menu Penawaran lalu isi pelanggan, tanggal, dan
item, lalu simpan. Dari tabel penawaran, tombol Setujui dan Buat Sales Order
hanya muncul untuk penawaran yang belum diputuskan dan pengguna yang punya
izin `setujui penawaran`. Dari tabel sales order, tombol Konfirmasi dan Buat
Invoice hanya muncul untuk order berstatus draft. Dari tabel invoice, tombol
Tandai Lunas hanya muncul untuk invoice yang belum lunas dan pengguna yang
punya izin `kelola invoice`. Dokumen yang sudah diputuskan atau sudah lunas
tidak bisa diubah statusnya lagi.

Endpoint `GET /api/v1/penjualan` menampilkan daftar invoice untuk website
lain, bisa disaring berdasarkan status dan dicari berdasarkan nomor invoice.
Pengurangan stok otomatis berjalan sejak modul Inventaris selesai di hari 7:
invoice yang ditandai lunas mengurangi stok di gudang invoice.

## Modul Pembelian

Menu Pembelian di panel admin berisi Purchase Order, Penerimaan Barang,
Invoice Pembelian, dan Retur Pembelian.
Cara kerja bisnisnya mengikuti alur beli biasa: purchase order dibuat untuk
pemasok, kalau sudah disepakati purchase order disetujui dan berubah jadi
penerimaan barang, lalu barang yang datang diperiksa dan penerimaan ditandai
diterima. Saat penerimaan ditandai diterima, invoice pembelian dibuat otomatis
dari penerimaan itu dan menjadi hutang ke pemasok sampai ditandai lunas.
Barang rusak atau tidak sesuai bisa dikembalikan lewat retur pembelian yang
disetujui atau ditolak manajer.

Setiap dokumen punya nomor otomatis (purchase order `PO-YYYYMM-0001`,
penerimaan `GRN-YYYYMM-0001`, invoice pembelian `PIN-YYYYMM-0001`, retur
pembelian `RTB-YYYYMM-0001`), pemasok, cabang, gudang, tanggal, dan catatan.
Purchase order juga punya tanggal perkiraan datang, invoice pembelian juga
punya tanggal jatuh tempo (bawaan 14 hari setelah tanggal invoice). Baris item diisi produk,
jumlah, harga beli, dan diskon; subtotal tiap baris dihitung otomatis. Harga
beli terisi otomatis dari harga beli produk saat produk dipilih. Total dokumen
dihitung dari subtotal dikurangi diskon lalu ditambah PPN 11 persen, dan total
tidak pernah negatif.

Cara pakai di panel: buka menu Purchase Order lalu isi pemasok, tanggal,
perkiraan datang, dan item, lalu simpan. Dari tabel purchase order, tombol
Setujui dan Buat Penerimaan hanya muncul untuk purchase order yang belum
diputuskan dan pengguna yang punya izin `setujui purchase order`; tombol Tolak
hanya muncul untuk purchase order draft atau terkirim. Dari tabel penerimaan
barang, tombol Tandai Diterima dan Batalkan hanya muncul untuk penerimaan yang
masih draft dan pengguna yang punya izin `kelola penerimaan barang`. Dari tabel
invoice pembelian, tombol Tandai Lunas hanya muncul untuk invoice yang belum
lunas atau dibatalkan dan pengguna yang punya izin `kelola invoice pembelian`.
Dari tabel retur pembelian, tombol Setujui dan Tolak hanya muncul untuk retur
yang belum diputuskan dan pengguna yang punya izin `kelola retur pembelian`.
Dokumen yang sudah diputuskan tidak bisa diubah statusnya lagi.

Endpoint `GET /api/v1/pembelian` menampilkan daftar purchase order untuk
website lain, bisa disaring berdasarkan status dan dicari berdasarkan nomor
purchase order. Endpoint `GET /api/v1/pembelian/invoice` menampilkan daftar
invoice pembelian dengan cara yang sama, untuk memantau hutang ke pemasok dari
website lain. Stok bertambah otomatis saat penerimaan ditandai diterima, karena
modul Inventaris sudah selesai di hari 7.

## Modul Inventaris

Menu Inventaris di panel admin berisi Stok, Mutasi Stok, Transfer Stok, Opname
Stok, dan Peringatan Stok.
Cara kerja bisnisnya: setiap produk punya stok di tiap gudang, jadi produk yang
sama bisa berjumlah beda di Gudang Utama dan Gudang Cadangan. Stok tidak diubah
langsung dari angka di tabel; stok berubah lewat dokumen bisnis (penerimaan,
penjualan, retur, transfer, opname) dan setiap perubahan dicatat sebagai mutasi
dengan jumlah sebelum dan sesudah, supaya selisih stok selalu bisa ditelusuri
sampai ke dokumen sumbernya.

Perubahan stok otomatis berjalan seperti ini: penerimaan barang yang ditandai
diterima menambah stok di gudang penerimaan, invoice penjualan yang ditandai
lunas mengurangi stok di gudang invoice, retur penjualan yang disetujui
mengembalikan stok ke gudang retur, dan retur pembelian yang disetujui
mengurangi stok di gudang retur karena barang kembali ke pemasok. Dokumen yang
tidak memilih gudang tidak mengubah stok, karena stok dicatat per produk per
gudang. Stok boleh minus: barang bisa keluar sebelum stok tercatat, misalnya
penjualan lama yang baru diinput. Stok minus ditandai di tabel dan dasbor
supaya segera dikoreksi lewat opname, bukan ditolak diam-diam sehingga
penjualan tidak bisa dicatat.

Setiap produk di tiap gudang punya stok minimum. Bila stok turun sampai batas
minimum, produk ditandai Menipis di tabel Stok dan dihitung di dasbor, sebagai
tanda produk perlu dipesan lagi. Stok minimum diatur dari halaman ubah Stok;
angka stok sendiri tidak bisa diubah dari form, hanya lewat mutasi.

Transfer stok memindahkan barang antar gudang. Transfer punya nomor otomatis
(`TRF-YYYYMM-0001`), gudang asal, gudang tujuan, cabang, tanggal, dan item
produk dengan jumlah. Dari tabel transfer, tombol Selesaikan Transfer hanya
muncul untuk transfer yang masih draft dan pengguna yang punya izin `kelola
transfer stok`; saat diselesaikan, stok gudang asal berkurang dan stok gudang
tujuan bertambah dalam satu transaksi, jadi gagal di tengah berarti tidak ada
stok yang berubah. Transfer dengan gudang asal dan tujuan yang sama ditolak.
Tombol Batalkan hanya muncul untuk transfer yang masih draft. Transfer yang
sudah selesai atau dibatalkan tidak bisa diubah statusnya lagi.

Opname stok dipakai saat hitung fisik di gudang: buat opname dengan nomor
otomatis (`OPN-YYYYMM-0001`), gudang, tanggal, dan petugas yang menghitung,
lalu isi tiap produk dengan hasil hitungnya; stok sistem terisi otomatis dari
gudang saat produk dipilih dan selisihnya langsung terlihat. Dari tabel opname,
tombol Selesaikan Opname hanya muncul untuk opname yang masih draft dan
pengguna yang punya izin `kelola opname stok`; saat diselesaikan, stok tiap
item disesuaikan ke hasil hitung dan selisihnya dicatat sebagai mutasi jenis
opname dalam satu transaksi. Stok sistem dibaca ulang saat penyelesaian, jadi
perubahan stok yang terjadi selama opname masih draft tetap tercatat benar.
Opname tanpa selisih tidak membuat mutasi. Tombol Batalkan hanya muncul untuk
opname yang masih draft; opname yang sudah selesai atau dibatalkan tidak bisa
diubah statusnya lagi.

Peringatan Stok menampilkan semua produk yang stoknya sudah sampai atau di
bawah batas minimum, dengan label Menipis atau Minus. Halaman ini hanya bisa
dibaca: stok diperbaiki lewat opname, bukan dari halaman ini. Dari tiap baris
peringatan, tombol Buat Opname membuat draf opname untuk gudang dan produk itu
supaya selisihnya segera dihitung; tombol ini hanya muncul untuk pengguna yang
punya izin `kelola opname stok`. Perintah `php artisan erp:cek-stok-minimum`
menampilkan daftar yang sama di terminal (tambah `--minus` untuk stok minus
saja), cocok dipasang di penjadwal server untuk pengecekan rutin.

Dasbor menampilkan jumlah produk berstok, nilai stok (dihitung dari harga beli
produk), jumlah produk menipis, jumlah produk minus, transfer yang masih draft,
opname yang masih draft, dan mutasi hari ini.

Endpoint `GET /api/v1/stok` menampilkan daftar stok untuk website lain, bisa
disaring berdasarkan gudang (`warehouse_id`), dicari berdasarkan nama atau SKU
produk (`search`), dan difilter `menipis` atau `minus` lewat parameter
`filter`. Endpoint `GET /api/v1/stok/mutasi` menampilkan riwayat mutasi stok,
bisa disaring berdasarkan produk (`product_id`), gudang (`warehouse_id`), dan
jenis mutasi (`type`: masuk, keluar, pindah_masuk, pindah_keluar, opname).
Endpoint `GET /api/v1/stok/opname` menampilkan daftar opname, bisa disaring
berdasarkan gudang (`warehouse_id`) dan status (`status`), lalu
`GET /api/v1/stok/opname/{id}` menampilkan satu opname beserta itemnya.
Endpoint `GET /api/v1/stok/peringatan` menampilkan produk yang stoknya sudah
sampai batas minimum, bisa disaring berdasarkan gudang dan difilter `minus`.

## Modul Akuntansi

Menu Akuntansi di panel admin berisi Bagan Akun dan Jurnal Umum.
Cara kerja bisnisnya mengikuti pembukuan berpasangan: setiap transaksi dicatat
sebagai jurnal dengan total debit sama dengan total kredit, dan saldo tiap akun
dihitung dari jurnal yang sudah diposting saja; jurnal yang masih draft belum
memengaruhi saldo apa pun.

Bagan akun berisi 29 akun standar perusahaan dagang, disusun mengikuti pola
Aureus ERP: 1xxx aset (Kas, Bank, Piutang Usaha, Persediaan Barang, Aset
Tetap), 2xxx kewajiban (Hutang Usaha, Hutang Gaji, Hutang PPN Keluaran), 3xxx
ekuitas (Modal Pemilik, Laba Ditahan, Prive Pemilik), 4xxx pendapatan
(Pendapatan Penjualan, Pendapatan Jasa, Pendapatan Lain-lain), dan 5xxx beban
(Beban Pokok Penjualan, Beban Gaji, Beban Sewa, Beban Listrik dan Air, Beban
Transportasi, Beban Perlengkapan Kantor, Beban Penyusutan, Beban Lain-lain).
Akun bisa punya akun induk, misalnya Kas Kecil di bawah Kas; akun induk hanya
pengelompok dan jurnal dicatat di akun anaknya. Saldo normal terisi otomatis
dari jenis akun: aset dan beban bersaldo normal debit, kewajiban, ekuitas, dan
pendapatan bersaldo normal kredit. Seeder juga membuat satu jurnal contoh yang
sudah diposting: setoran modal awal pemilik Rp10.000.000 ke Kas di Tangan.

Jurnal umum punya nomor otomatis (`JRN-YYYYMM-0001`), tanggal, keterangan,
jenis dan nomor referensi (misalnya nomor invoice atau purchase order yang
dicatat), serta baris-baris akun dengan debit atau kredit. Satu baris hanya
boleh berisi debit atau kredit, tidak keduanya, dan formulir menolak jurnal
yang total debitnya tidak sama dengan total kredit. Dari tabel jurnal, tombol
Posting hanya muncul untuk jurnal yang masih draft dan pengguna yang punya izin
`posting jurnal`; saat diposting, jurnal dicatat siapa yang memposting dan
kapan, lalu terkunci dan tidak bisa diubah atau dibatalkan lagi. Tombol
Batalkan hanya muncul untuk jurnal yang masih draft dan pengguna yang punya
izin `ubah akuntansi`. Jurnal yang sudah dibatalkan juga tidak bisa diposting.

Buku besar menampilkan saldo berjalan satu akun: saldo awal, tiap baris jurnal
yang sudah diposting dalam rentang tanggal, dan saldo akhir. Neraca saldo
menampilkan semua akun aktif beserta total debit dan kreditnya; bila total
debit sama dengan total kredit, jurnal tercatat dengan benar.

Laporan keuangan dihitung dari jurnal yang sudah diposting saja dan tersedia
di menu Akuntansi sebagai tiga halaman: Neraca, Laba Rugi, dan Arus Kas.
Neraca menampilkan aset lawan kewajiban ditambah ekuitas dan laba berjalan
sampai tanggal yang dipilih, lengkap dengan penanda seimbang atau tidak.
Laporan Laba Rugi menampilkan pendapatan dan beban dalam satu periode beserta
laba atau rugi bersihnya. Laporan Arus Kas menampilkan mutasi akun kas dan
bank (kode 11xx dan 12xx) yang dikelompokkan jadi aktivitas operasi,
investasi, dan pendanaan menurut lawan terbesar tiap jurnal: lawan berupa
aset tetap berarti investasi, lawan berupa ekuitas berarti pendanaan,
sisanya operasi. Pindah kas antar akun kas sendiri tidak dihitung karena
total kas tidak berubah. Saldo akhir laporan dicocokkan dengan saldo akun
kas dan bank, dan halaman menandai bila keduanya tidak cocok. Ketiga
halaman bisa disaring tanggal atau periodenya dan hanya bisa dibuka pengguna
yang punya izin `lihat akuntansi`.

Endpoint `GET /api/v1/akuntansi/akun` menampilkan daftar akun untuk website
lain, bisa disaring berdasarkan jenis (`type`: aset, kewajiban, ekuitas,
pendapatan, beban) dan dicari berdasarkan kode atau nama (`search`), lalu
`GET /api/v1/akuntansi/akun/{id}` menampilkan satu akun beserta saldonya.
Endpoint `GET /api/v1/akuntansi/jurnal` menampilkan daftar jurnal, bisa
disaring berdasarkan status (`status`) dan dicari berdasarkan nomor atau
keterangan (`search`), lalu `GET /api/v1/akuntansi/jurnal/{id}` menampilkan
satu jurnal beserta baris dan akunnya. Endpoint
`GET /api/v1/akuntansi/buku-besar/{id_akun}` menampilkan buku besar akun itu,
bisa dibatasi rentang tanggal (`from` dan `to`). Endpoint
`GET /api/v1/akuntansi/neraca-saldo` menampilkan neraca saldo beserta total
debit, total kredit, dan penanda seimbang atau tidak. Tiga endpoint laporan:
`GET /api/v1/akuntansi/laporan/neraca` menerima tanggal (`date`) dan
menampilkan aset, kewajiban, ekuitas, laba berjalan, dan penanda seimbang;
`GET /api/v1/akuntansi/laporan/laba-rugi` menerima periode (`from` dan `to`)
dan menampilkan pendapatan, beban, dan laba bersih;
`GET /api/v1/akuntansi/laporan/arus-kas` menerima periode yang sama dan
menampilkan saldo awal, arus operasi, investasi, pendanaan, arus bersih,
saldo akhir, dan penanda cocok dengan saldo akun kas dan bank. Semua endpoint
laporan membutuhkan token Sanctum.

## Modul CRM

Menu CRM di panel admin berisi Lead, Tindak Lanjut, Tahap Lead, dan Alasan
Kalah. Cara kerja bisnisnya mengikuti alur jualan biasa: calon pelanggan
masuk sebagai lead, dihubungi dan dinilai lewat tindak lanjut, lalu dipindah
dari satu tahap ke tahap berikutnya sampai menang atau kalah. Lead yang menang
dikonversi menjadi pelanggan dan bisa langsung dibuatkan penawaran di modul
Penjualan.

Lead punya nama, perusahaan, email, telepon, sumber (website, referensi,
pameran, telepon, media sosial, lainnya), nilai estimasi, probabilitas,
perkiraan tanggal penutupan, penanggung jawab, dan catatan. Tahap pipeline
bawaan mengikuti Aureus ERP: Baru, Dihubungi, Kualifikasi, Penawaran, Menang,
dan Kalah. Tahap Menang dan Kalah bersifat final: lead yang menang tidak bisa
kembali ke tahap aktif, dan lead yang kalah tidak bisa dikonversi. Pindah ke
tahap Kalah wajib memilih alasan kalah (harga terlalu tinggi, memilih
pesaing, tidak ada anggaran, tidak ada respons, kebutuhan berubah).

Tindak lanjut mencatat tiap interaksi dengan lead: telepon, email, pertemuan,
WhatsApp, atau catatan, lengkap dengan perihal, keterangan, dan tenggat.
Tindak lanjut yang belum selesai dan sudah lewat tenggatnya ditandai lewat
tenggat di tabel. Dari tabel lead, tombol Konversi ke Pelanggan hanya muncul
untuk lead yang belum dikonversi, belum kalah, dan pengguna yang punya izin
`konversi lead`; saat dikonversi, ERP membuat kontak pelanggan baru dengan
kode `PLG-0001` dan seterusnya, menghubungkan lead ke kontak itu, memindahkan
lead ke tahap Menang, dan mencatat aktivitas konversinya.

Endpoint `GET /api/v1/crm/tahap` menampilkan daftar tahap beserta jumlah
lead di tiap tahap. Endpoint `GET /api/v1/crm/leads` menampilkan daftar
lead, bisa disaring berdasarkan tahap (`lead_stage_id`), sumber (`source`),
dan penanggung jawab (`assigned_to_id`), serta dicari berdasarkan nama,
perusahaan, atau email (`search`). Endpoint `POST /api/v1/crm/leads`
membuat lead baru (tahap diisi otomatis ke tahap bawaan bila tidak diisi),
`GET /api/v1/crm/leads/{id}` menampilkan satu lead beserta tahap,
aktivitas, dan kontaknya, dan `PUT /api/v1/crm/leads/{id}` mengubah lead;
pindah ke tahap kalah lewat endpoint ini wajib menyertakan alasan kalah
(`lost_reason_id`). Endpoint `GET /api/v1/crm/leads/{id}/aktivitas`
menampilkan tindak lanjut lead itu (bisa disaring yang belum selesai dengan
`belum_selesai=1`), `POST /api/v1/crm/leads/{id}/aktivitas` menambah tindak
lanjut, `POST /api/v1/crm/aktivitas/{id}/selesai` menandai satu tindak lanjut
selesai, dan `POST /api/v1/crm/leads/{id}/konversi` mengonversi lead menjadi
pelanggan. Semua endpoint CRM membutuhkan token Sanctum.

## Pengguna, peran, dan log aktivitas

Setiap pengguna masuk dengan email dan kata sandi, lalu hanya membuka menu yang
diizinkan perannya. Peran bawaan: Super Admin (lolos semua pemeriksaan izin), Admin (memegang
semua izin yang ada), Manajer (lihat dan ubah data master, lihat pengguna dan
log, lihat/buat/ubah HR, menyetujui cuti, mengelola penggajian, lihat/buat/ubah
pembelian, menyetujui purchase order, mengelola penerimaan barang), Staf (lihat,
buat, dan ubah data master, lihat HR, lihat pembelian), Kasir (hanya lihat data master, lihat dan buat penjualan). Peran dan izin bisa diubah dari menu Pengguna dan Peran di panel
admin.

Pengaturan perusahaan (nama, alamat, telepon, email, NPWP, mata uang, tarif
PPN) diisi dari menu Pengaturan, bagian Pengaturan Perusahaan. Tarif PPN bawaan
adalah 11 persen dan dipakai modul penjualan dan pembelian nanti.

Setiap pembuatan, perubahan, dan penghapusan data master tercatat di Log
Aktivitas (menu Keamanan) beserta pengguna, waktu, dan nilai lama serta baru
untuk perubahan. Log tidak bisa diubah atau dihapus dari panel. Peran untuk
modul Penjualan: Manajer boleh lihat, buat, dan ubah penjualan, menyetujui
penawaran, dan mengelola invoice; Staf hanya boleh melihat penjualan; Kasir
boleh melihat dan membuat penjualan.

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

## Pengembangan dan pengujian

Seluruh 45 model punya factory di `database/factories/`, jadi data uji bisa
dibuat tanpa mengisi formulir satu per satu:

```php
Product::factory()->count(10)->create();
Employee::factory()->create(['branch_id' => $cabang->id]);
```

Jalankan tes dan periksa gaya kode sebelum commit:

```bash
php artisan test
php vendor/bin/pint --test
```

Tes memakai database SQLite terpisah dan tidak mengubah data pengembangan.

## Cara menghubungkan ke website lain

ERP adalah sistem pusat. Website lain terhubung lewat API memakai URL API dan
token. Agar terhubung, ERP dan website yang terhubung keduanya harus online.

### 1. Buat token API

Masuk ke panel admin sebagai Super Admin atau Admin, buka menu Pengaturan,
bagian Token API, lalu tekan Buat Token. Isi nama token (mis. Toko Online),
pilih pengguna pemilik token, dan centang kemampuan yang dibutuhkan website
tersebut. Token hanya ditampilkan sekali saat dibuat: salin dan simpan di
tempat aman. Token yang hilang tidak bisa dilihat lagi, buat token baru dan
cabut token yang lama dari daftar yang sama.

Kemampuan token mengikuti modul, jadi satu website hanya mendapat akses yang
ia butuhkan. Contoh: toko online cukup `produk:baca` dan `penjualan:baca`,
sementara aplikasi kasir mitra cukup `penjualan:baca` dan `stok:baca`.

| Kemampuan | Boleh memanggil |
| --- | --- |
| `produk:baca` | `GET /api/v1/produk` |
| `kontak:baca` | `GET /api/v1/kontak` |
| `karyawan:baca` | `GET /api/v1/karyawan` |
| `penjualan:baca` | `GET /api/v1/penjualan`, `GET /api/v1/penjualan/penawaran`, `GET /api/v1/penjualan/order`, `GET /api/v1/penjualan/order/{id}` |
| `pembelian:baca` | `GET /api/v1/pembelian`, `GET /api/v1/pembelian/order/{id}`, `GET /api/v1/pembelian/invoice` |
| `stok:baca` | `GET /api/v1/stok`, `GET /api/v1/stok/mutasi`, `GET /api/v1/stok/opname`, `GET /api/v1/stok/opname/{id}`, `GET /api/v1/stok/peringatan` |
| `akuntansi:baca` | `GET /api/v1/akuntansi/akun`, `GET /api/v1/akuntansi/akun/{id}`, `GET /api/v1/akuntansi/jurnal`, `GET /api/v1/akuntansi/jurnal/{id}`, `GET /api/v1/akuntansi/buku-besar/{id}`, `GET /api/v1/akuntansi/neraca-saldo`, `GET /api/v1/akuntansi/laporan/neraca`, `GET /api/v1/akuntansi/laporan/laba-rugi`, `GET /api/v1/akuntansi/laporan/arus-kas` |
| `crm:baca` | `GET /api/v1/crm/tahap`, `GET /api/v1/crm/leads`, `GET /api/v1/crm/leads/{id}`, `GET /api/v1/crm/leads/{id}/aktivitas` |
| `crm:tulis` | `POST /api/v1/crm/leads`, `PUT /api/v1/crm/leads/{id}`, `POST /api/v1/crm/leads/{id}/aktivitas`, `POST /api/v1/crm/leads/{id}/konversi`, `POST /api/v1/crm/aktivitas/{id}/selesai` |
| `hr:baca` | `GET /api/v1/hr/absensi`, `GET /api/v1/hr/cuti`, `GET /api/v1/hr/penggajian` |

### 2. Panggil API dari website lain

Di website lain, simpan URL dasar API (contoh: `https://erp.domainmu.id/api/v1`)
dan tokennya sebagai environment variable, jangan ditulis di kode. Kirim
request dengan header `Authorization: Bearer <token>` dan
`Accept: application/json`.

```bash
curl -H "Authorization: Bearer <token>" \
     -H "Accept: application/json" \
     "https://erp.domainmu.id/api/v1/produk?search=kabel&per_page=10"
```

Contoh memakai PHP (Laravel) dari website lain:

```php
use Illuminate\Support\Facades\Http;

$respons = Http::withToken(env('ERP_API_TOKEN'))
    ->acceptJson()
    ->get(env('ERP_API_URL').'/produk', ['search' => 'kabel']);

$produk = $respons->json('data');
```

### 3. Format respons dan batas laju

Daftar memakai paginasi Laravel: respons berisi `data` (isi halaman),
`links`, dan `meta` (`current_page`, `last_page`, `per_page`, `total`).
Parameter `per_page` mengatur isi halaman (bawaan 15). Filter umum:
`search` untuk mencari, `status` untuk menyaring status dokumen, dan
`warehouse_id`, `product_id`, `employee_id`, atau `period` sesuai endpoint.

Batas laju API adalah 60 request per menit per pengguna atau alamat IP.
Respons membawa header `X-RateLimit-Limit` dan `X-RateLimit-Remaining`;
bila batas terlewati, API menjawab 429. Kode status lain: 401 bila token
tidak ada atau sudah dicabut, 403 bila token tidak punya kemampuan untuk
endpoint itu, 404 bila data tidak ditemukan, dan 422 bila isi request
tidak lolos validasi.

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
