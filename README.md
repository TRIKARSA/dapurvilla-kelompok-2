# dapurvilla-web

Aplikasi pemesanan dengan dasbor pelanggan Laravel, panel admin Filament, dan PostgreSQL. Pelanggan mengajukan pesanan dengan deskripsi produk, kuantitas, dan pilihan pemenuhan. Admin menetapkan harga satuan akhir di panel. Seluruh nilai uang disimpan sebagai rupiah bulat.

## Menjalankan aplikasi

Siapkan PHP 8.3+, Composer, ekstensi pdo_pgsql dan intl, serta PostgreSQL 15+. Buat database kosong dan pengguna yang memiliki hak membuat tabel dan fungsi di database tersebut.

```sh
cp .env.example .env
composer install
npm ci
```

Isi DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di .env, lalu jalankan:

```sh
php artisan key:generate
php artisan migrate
php artisan store:admin admin@example.com
npm run build
php artisan serve
```

Buka / untuk halaman depan publik, /register untuk membuat akun pelanggan, /customer/dashboard untuk dasbor pelanggan, dan /admin untuk panel admin. Perintah pembuatan admin meminta kata sandi melalui terminal. Untuk produksi, arahkan document root ke public/ dan aktifkan HTTPS. Kontak pemilik dan metode pembayaran dapat diatur melalui variabel `OWNER_WHATSAPP`, `OWNER_INSTAGRAM`, `OWNER_MAPS_URL`, dan `PAYMENT_METHODS`.

Area pelanggan tersedia di `/customer/dashboard`, `/customer/orders`, `/customer/payments`, `/customer/documents`, `/customer/addresses`, `/customer/profile`, dan `/customer/notifications`. Alur belanja tersedia di `/customer/catalog` dan `/customer/cart`. Unggah bukti disimpan pada disk `local` privat di `storage/app/private`; jangan pindahkan disk ini ke direktori publik. Jalankan `php artisan migrate` setelah memperbarui kode.

## Pemenuhan dan notifikasi

| Pemenuhan | Urutan status |
| --- | --- |
| Diantar | pending → confirmed → processing → ready → shipped → delivered → received → completed |
| Ambil sendiri | pending → confirmed → processing → ready → received → completed |

Admin mengonfirmasi harga, mengelola produksi, mencatat pengiriman dan kedatangan, serta menutup pesanan. Hanya pelanggan pemilik pesanan yang dapat mencatat received. Admin dapat membatalkan pesanan pada tahap pending atau confirmed. Pembatalan bersifat final dan pengembalian dana dicatat tersendiri.

PostgreSQL mengunci baris pesanan saat perubahan status. Setiap perubahan yang diterima menulis peristiwa, identitas pelaku, waktu aktual, dan notifikasi pelanggan dalam satu transaksi. Linimasa vertikal menampilkan hanya peristiwa yang sudah tercatat. Dasbor menampilkan 30 notifikasi terakhir dan mendukung penandaan sudah dibaca. Zona waktu tampilan ditentukan oleh APP_TIMEZONE.

## Pembayaran dan dokumen

| Peristiwa | Hasil |
| --- | --- |
| Konfirmasi dengan harga akhir | Satu faktur berisi produk, kuantitas, harga satuan, dan total |
| Pelanggan memasukkan nominal, metode, dan referensi transaksi | Catatan pembayaran menunggu verifikasi |
| Admin mencocokkan transaksi dengan pembayaran yang benar-benar diterima dan memilih Verifikasi | Satu kuitansi untuk pembayaran tersebut |
| Jumlah terverifikasi mencapai total faktur | Status paid dan satu kuitansi lunas yang merinci seluruh pembayaran |
| Admin mencatat pengembalian seluruh dana terverifikasi dengan referensi pengembalian | Catatan pengembalian dan status refunded |

Status pembayaran dimulai dari unpaid, menjadi partially_paid setelah pembayaran sebagian, lalu paid saat lunas. Pengembalian penuh juga tersedia dari partially_paid. Admin mencatat pengembalian setelah transfer dana dilakukan. Refunded menutup penerimaan pembayaran tambahan pada tagihan itu.

Verifikasi berjalan atomik. Verifikasi ulang terhadap pembayaran yang sama mengembalikan hasil yang sudah ada. Verifikasi bersamaan untuk satu pesanan diserialkan dengan kunci baris. Pembayaran melebihi saldo ditolak. Status pemenuhan tidak digunakan untuk menentukan penerbitan kuitansi.

Dokumen menyimpan snapshot JSONB saat diterbitkan, termasuk identitas pelanggan, rincian pesanan, pembayaran terverifikasi, waktu, petugas, dan saldo saat itu. PDF dan kedua format termal membaca snapshot yang sama. Pelanggan dan admin dapat membuka kembali dokumen dari detail pesanan. Pilih ukuran gulungan yang sesuai di pengandar printer, skala 100%, margin nol, dan nonaktifkan header/footer peramban.

## Pengujian

```sh
bash tests/postgres.sh
```

Suite ini memakai initdb dan postgres dari instalasi server PostgreSQL lokal. Jalankan sebagai pengguna biasa. Suite membuat cluster sementara, menjalankan migrasi, memeriksa kedua alur, otorisasi transisi, waktu notifikasi, pembatalan, pembayaran, pengembalian, imutabilitas dan penerbitan dokumen, lalu menguji rollback dan penerapan kembali skema.

Untuk tes antarmuka HTTP, sediakan database uji PostgreSQL yang dapat dijangkau. Pengguna uji memerlukan hak membuat schema. Setiap tes membuat schema tersendiri di dalam transaksi dan melakukan rollback saat selesai.

```sh
DB_DATABASE=dapurvilla_test vendor/bin/phpunit
```

Tes HTTP memeriksa pelacakan, konfirmasi pengambilan, notifikasi, akses antar-pelanggan, PDF dan cetak ulang pada kedua lebar kertas. Perintah composer test menjalankan kedua suite.

Rincian implementasi dan hasil verifikasi dashboard dicatat di [docs/PROGRESS.md](docs/PROGRESS.md).

Untuk pengembangan frontend gunakan `npm run dev`; untuk deployment jalankan `npm run build` sebelum melayani aplikasi.
