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
php artisan serve --host=127.0.0.1 --port=8001
```

Untuk login Google lokal, buka aplikasi di http://127.0.0.1:8001 dan daftarkan `http://127.0.0.1:8001/auth/google/callback` sebagai URI pengalihan aplikasi di Google Cloud. Pelanggan dan admin masuk dari /login. Aplikasi membuka dasbor sesuai peran akun.

Buka / untuk halaman depan publik, /register untuk membuat akun pelanggan, /customer/dashboard untuk dasbor pelanggan, dan /admin untuk panel admin. Perintah pembuatan admin meminta kata sandi melalui terminal. Untuk produksi, arahkan document root ke public/ dan aktifkan HTTPS. Kontak pemilik dan metode pembayaran dapat diatur melalui variabel `OWNER_WHATSAPP`, `OWNER_INSTAGRAM`, `OWNER_MAPS_URL`, dan `PAYMENT_METHODS`.

Area pelanggan tersedia di `/customer/dashboard`, `/customer/orders`, `/customer/payments`, `/customer/documents`, `/customer/addresses`, `/customer/profile`, dan `/customer/notifications`. Alur belanja tersedia di `/customer/catalog` dan `/customer/cart`. Unggah bukti disimpan pada disk `local` privat di `storage/app/private`; jangan pindahkan disk ini ke direktori publik. Jalankan `php artisan migrate` setelah memperbarui kode.

## Struktur proyek

### Folder dan file di tingkat utama

| Lokasi | Fungsi |
| --- | --- |
| [`app/`](app/) | Kode aplikasi Laravel. Berisi controller, model, kebijakan akses, layanan bisnis, komponen Livewire, dan panel admin Filament. |
| [`routes/`](routes/) | [`web.php`](routes/web.php) mendaftarkan URL halaman publik, akun, pelanggan, dokumen, dan webhook Midtrans. [`console.php`](routes/console.php) mendefinisikan perintah `store:admin`. |
| [`bootstrap/`](bootstrap/) | [`app.php`](bootstrap/app.php) memuat rute dan middleware Laravel. [`providers.php`](bootstrap/providers.php) mendaftarkan penyedia panel admin. |
| [`config/`](config/) | `app.php` mengatur aplikasi dan zona waktu, `auth.php` mengatur guard pengguna, `database.php` mengatur koneksi PostgreSQL, dan `filesystems.php` menentukan disk penyimpanan. `services.php` membaca konfigurasi Google, Midtrans, dan Groq dari lingkungan. `store.php` mendefinisikan pengaturan toko dan lama cache katalog. `pricelist.php` menyediakan katalog cadangan sebelum migrasi menu dijalankan. |
| [`database/`](database/) | Migrasi, skema awal, dan fungsi PostgreSQL untuk siklus pesanan, pembayaran, dan penerbitan dokumen. |
| [`resources/`](resources/) | Template Blade dan sumber CSS serta JavaScript yang dibangun melalui Vite. |
| [`public/`](public/) | Document root. [`index.php`](public/index.php) menerima permintaan HTTP. `css/` memuat gaya halaman depan dan footer, `images/` memuat logo dan foto menu, dan `downloads/` memuat PDF daftar harga. Hasil build Vite berada di `public/build/`. |
| `storage/` | Data saat aplikasi berjalan. `storage/app/private/` menyimpan bukti transfer, `storage/framework/` menampung sesi file, cache, dan Blade terkompilasi, dan `storage/logs/` berisi log aplikasi. Foto menu unggahan admin berada di `public/images/menu/` melalui disk `catalog`. |
| [`tests/`](tests/) | Pengujian HTTP dengan PHPUnit serta pengujian aturan transaksi langsung di PostgreSQL. |
| [`docs/`](docs/) | [`KATALOG-MENU.md`](docs/KATALOG-MENU.md) menjelaskan kontrak katalog, [`AUDIT-FITUR.md`](docs/AUDIT-FITUR.md) mencatat audit, dan [`PROGRESS.md`](docs/PROGRESS.md) mencatat perkembangan implementasi. |
| [`artisan`](artisan), [`composer.json`](composer.json), [`composer.lock`](composer.lock) | Perintah CLI Laravel, dependensi PHP, dan versi dependensi yang dikunci. Composer memasang pustaka ke `vendor/`. |
| [`package.json`](package.json), [`package-lock.json`](package-lock.json), [`vite.config.js`](vite.config.js) | Perintah dan dependensi frontend, versi yang dikunci, serta daftar aset yang dibangun Vite. npm memasang pustaka ke `node_modules/`. |
| [`.env.example`](.env.example), `.env`, [`.gitignore`](.gitignore) | Templat konfigurasi, pengaturan lokal berisi kredensial, dan daftar pengecualian Git untuk konfigurasi privat serta hasil build. |

### Backend Laravel dan Filament

| Lokasi | Fungsi |
| --- | --- |
| [`app/Http/Controllers/`](app/Http/Controllers/) | Menerima permintaan dari rute, memvalidasi input, membaca atau memperbarui data melalui model dan layanan, lalu mengembalikan halaman, pengalihan, respons webhook, atau berkas. |
| [`app/Http/Middleware/`](app/Http/Middleware/) | `EnsureCustomer.php` membatasi area pelanggan. `RequireTwoFactor.php` memeriksa verifikasi sesi pada akun yang mengaktifkan 2FA. |
| [`app/Models/`](app/Models/) | `User` mewakili akun, `CustomerAddress` alamat tersimpan, `Menu` paket katalog, `Order` pesanan dengan UUID publik, `Payment` catatan pembayaran, dan `Document` faktur serta bukti pembayaran berbasis snapshot. |
| [`app/Policies/`](app/Policies/) | Memeriksa hak akses untuk alamat, dokumen, menu, pesanan, dan pembayaran. |
| [`app/Services/Store.php`](app/Services/Store.php) | Memanggil fungsi PostgreSQL untuk konfirmasi harga, perpindahan status, verifikasi dan penolakan pembayaran, serta pencatatan pengembalian dana. |
| [`app/Services/MidtransSandbox.php`](app/Services/MidtransSandbox.php) | Memulai sesi pembayaran Sandbox, memeriksa tanda tangan webhook, dan mencocokkan status serta nominal transaksi dengan Midtrans. |
| [`app/Services/MenuCatalog.php`](app/Services/MenuCatalog.php) | Menambah, mengubah, dan menghapus menu, termasuk pengelolaan kode paket dan berkas foto. |
| [`app/Services/AccountSignIn.php`](app/Services/AccountSignIn.php) | Mengatur alur login bersama, pengalihan menurut peran, dan bukti verifikasi 2FA dalam sesi. |
| [`app/Providers/AdminPanelProvider.php`](app/Providers/AdminPanelProvider.php) | Menyiapkan panel `/admin`, guard admin, tema, middleware, dan pendaftaran resource Filament. |
| [`app/Filament/Resources/`](app/Filament/Resources/) | `OrderResource.php`, `PaymentResource.php`, dan `MenuResource.php` mendefinisikan halaman admin, tabel, formulir, serta aksi tiap fitur. `ListOrders.php`, `ListPayments.php`, `ViewOrder.php`, dan halaman `ListMenus.php`, `CreateMenu.php`, serta `EditMenu.php` menangani tampilan atau aksi yang lebih spesifik. |
| [`app/Filament/Pages/Dashboard.php`](app/Filament/Pages/Dashboard.php), [`app/Filament/Auth/Pages/AdminLogin.php`](app/Filament/Auth/Pages/AdminLogin.php) | Menyiapkan data dasbor admin termasuk arus kas, serta halaman masuk Filament. |
| [`app/Livewire/Customer/OrdersTable.php`](app/Livewire/Customer/OrdersTable.php) | Menangani pencarian, filter status dan tanggal, serta paginasi daftar pesanan pelanggan. |

### Mencari file berdasarkan fitur

| Fitur | File yang perlu dibuka |
| --- | --- |
| Landing page | [`resources/views/landing.blade.php`](resources/views/landing.blade.php) untuk struktur halaman, [`public/css/landing.css`](public/css/landing.css) untuk gaya, dan [`resources/views/partials/footer.blade.php`](resources/views/partials/footer.blade.php) untuk footer. |
| Login, daftar akun, Google, dan 2FA | [`account.blade.php`](resources/views/account.blade.php) untuk formulir masuk dan daftar. [`AccountController.php`](app/Http/Controllers/AccountController.php), [`GoogleAuthController.php`](app/Http/Controllers/GoogleAuthController.php), serta [`TwoFactorController.php`](app/Http/Controllers/TwoFactorController.php) menangani proses akun. Template `two-factor*.blade.php` menampilkan verifikasi, pengaturan, dan kode pemulihan. |
| Beranda dan navigasi pelanggan | [`CustomerDashboardController.php`](app/Http/Controllers/CustomerDashboardController.php) menyiapkan data beranda. [`customer/dashboard.blade.php`](resources/views/customer/dashboard.blade.php) menampilkannya, sedangkan [`components/customer/layout.blade.php`](resources/views/components/customer/layout.blade.php) menyediakan header, navigasi, dan footer area pelanggan. |
| Katalog, kalkulator, dan keranjang | [`CustomerCatalogController.php`](app/Http/Controllers/CustomerCatalogController.php) menyiapkan katalog dan kalkulator. [`CustomerCartController.php`](app/Http/Controllers/CustomerCartController.php) mengelola jumlah porsi di sesi dan menyimpan pesanan saat checkout. Template terkait berada di [`resources/views/customer/`](resources/views/customer/). |
| Konsultasi menu | [`CateringConsultationController.php`](app/Http/Controllers/CateringConsultationController.php) memilih paket yang masuk anggaran, meminta bantuan Groq untuk pengurutan, dan menyediakan hasil cadangan dari katalog. [`consultation.blade.php`](resources/views/customer/consultation.blade.php) menampilkan formulir dan estimasi. |
| Pesanan dan pelacakan | [`CustomerOrderController.php`](app/Http/Controllers/CustomerOrderController.php) menangani daftar, detail, dan pesan ulang. [`OrderController.php`](app/Http/Controllers/OrderController.php) menangani pengajuan langsung, data detail, dan konfirmasi penerimaan. [`order.blade.php`](resources/views/order.blade.php) menampilkan detail dan memakai [`order-timeline.blade.php`](resources/views/components/customer/order-timeline.blade.php) untuk riwayat status. |
| Pembayaran | [`CustomerPaymentController.php`](app/Http/Controllers/CustomerPaymentController.php) menangani tagihan, unggah bukti transfer, dan akses bukti oleh admin. [`MidtransController.php`](app/Http/Controllers/MidtransController.php) menangani sesi, pemeriksaan status, dan webhook Sandbox. Tampilan ada di [`customer/payments/index.blade.php`](resources/views/customer/payments/index.blade.php). |
| Dokumen transaksi | [`CustomerDocumentController.php`](app/Http/Controllers/CustomerDocumentController.php) menyiapkan daftar dokumen pelanggan. [`DocumentController.php`](app/Http/Controllers/DocumentController.php) memeriksa akses dan merender [`document.blade.php`](resources/views/document.blade.php) untuk pratinjau, PDF A4, atau cetak termal 58/80 mm. |
| Profil, alamat, dan notifikasi | [`ProfileController.php`](app/Http/Controllers/ProfileController.php) mengelola profil dan kredensial. [`CustomerAddressController.php`](app/Http/Controllers/CustomerAddressController.php) mengelola beberapa alamat dan alamat utama. [`CustomerNotificationController.php`](app/Http/Controllers/CustomerNotificationController.php) menampilkan notifikasi dan menandainya sudah dibaca. |
| Gaya frontend | [`resources/css/app.css`](resources/css/app.css) adalah entry Tailwind untuk area pelanggan dan memuat [`customer-components.css`](resources/css/customer-components.css) serta [`security.css`](resources/css/security.css). [`admin.css`](resources/css/admin.css) dan [`admin-login.css`](resources/css/admin-login.css) mengatur Filament. [`resources/js/app.js`](resources/js/app.js) adalah entry JavaScript Vite. Livewire memuat Alpine untuk interaksi di template Blade. |

### Skema PostgreSQL dan pengujian

| Lokasi | Fungsi |
| --- | --- |
| [`database/store.sql`](database/store.sql), [`database/drop-store.sql`](database/drop-store.sql) | Skema dasar beserta fungsi transaksi, trigger, dan aturan integritas. File `drop-store.sql` dipakai oleh rollback migrasi dasar dan pengujian skema. |
| [`database/migrations/`](database/migrations/) | Dijalankan berurutan oleh Artisan. `000001` memuat skema awal, `000002` menambah Google dan profil, `000003` memperluas fitur pelanggan, `000004` menambah 2FA, `000005` menambah Midtrans, `000006` menambah UUID pesanan, dan `000007` menambah tabel katalog beserta paket awal. |
| [`database/sql/`](database/sql/) | Skrip PostgreSQL yang dipakai migrasi Midtrans dan UUID pesanan. |
| [`tests/Feature/`](tests/Feature/) | `CustomerTest.php` menguji alur pelanggan, pembayaran, dan dokumen. `GoogleAuthTest.php` menguji masuk lewat Google. `MenuCreateTest.php`, `MenuUpdateTest.php`, dan `MenuDeleteTest.php` menguji pengelolaan katalog. `MenuCatalogFixtures.php` menyiapkan data uji untuk pengujian menu. |
| [`tests/postgres.sh`](tests/postgres.sh) dan skrip `tests/*.sql` | Menjalankan klaster PostgreSQL sementara dan menguji siklus pesanan, transaksi Midtrans, serta UUID langsung pada skema. |
| [`phpunit.xml`](phpunit.xml) | Menetapkan suite HTTP dan konfigurasi lingkungan pengujian PHPUnit. |

Jalankan `php artisan route:list` untuk melihat rute yang aktif. Saat menelusuri URL, buka `routes/web.php` untuk rute Laravel atau `app/Filament/Resources/` untuk halaman resource admin. Untuk alur pembayaran, ikuti panggilan ke layanan aplikasi dan fungsi PostgreSQL. Untuk perubahan tampilan, cari template Blade yang dirender controller atau halaman Filament terkait.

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
| Jumlah terverifikasi mencapai total faktur | Status paid dan satu bukti pelunasan yang merinci seluruh pembayaran |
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

## Verifikasi dua faktor dan cache

Jalankan `php artisan migrate` untuk menambahkan kolom verifikasi dua faktor. Verifikasi dua faktor bersifat opsional. Admin dapat mengaktifkannya dari **Keamanan akun** di menu profil panel admin. Pelanggan dapat mengaktifkannya dari **Profil Saya**. Setelah masuk dengan kata sandi atau Google, sesi verifikasi berlaku selama 5 menit. Simpan kode pemulihan saat ditampilkan. Tiap kode pemulihan dapat digunakan sekali.

Kata sandi disimpan dengan bcrypt dan diperbarui saat login jika biaya hashing berubah. Simpan `APP_KEY` agar kunci autentikator yang terenkripsi tetap dapat dibaca setelah perubahan deployment.

Cache katalog menyimpan daftar kategori selama 300 detik. Atur `CATALOG_CACHE_SECONDS` sesuai kebutuhan atau isi `0` untuk menonaktifkan cache katalog. Keranjang dan sesi login menggunakan penyimpanan sesi. Data pesanan, harga pembayaran, dan dokumen tetap dibaca dari sumbernya.

## Midtrans Sandbox dan konsultasi menu

Terapkan migrasi setelah memperbarui kode, lalu jalankan build frontend.

```sh
php artisan migrate
npm run build
```

- Isi `MIDTRANS_SANDBOX_SERVER_KEY` pada `.env` dengan Server Key dari dashboard **Sandbox**. Siapkan **Payment Notification URL** berupa URL HTTPS publik yang mengarah ke `/webhooks/midtrans`. Untuk pengembangan lokal tanpa URL webhook publik, pelanggan bisa memilih **Periksa status Midtrans** agar aplikasi mengambil status langsung dari Midtrans.
- Midtrans membayar sisa tagihan utuh. Transfer manual tetap dapat dibayar sebagian dan memerlukan unggah bukti serta verifikasi admin. Satu pesanan hanya bisa memiliki satu sesi Midtrans yang masih aktif. Jika halaman pembayaran ditutup, periksa status sebelum memilih metode lain.
- Perubahan status dari browser tidak menandai transaksi lunas. Aplikasi memeriksa tanda tangan webhook, mengambil status dari API, mencocokkan ID dan nominal, lalu menerbitkan dokumen dari transaksi yang tercatat. Pengembalian dana di aplikasi mencatat dana yang telah dikembalikan di luar aplikasi.
- Isi `GROQ_API_KEY` pada `.env` dengan kunci Groq yang aktif. `GROQ_MODEL` menentukan model konsultasi. Buka **Konsultasi menu** dari dasbor pelanggan. Groq menerima jenis acara, jenis hidangan, jumlah tamu, anggaran, dan daftar menu yang sesuai. Jika Groq belum aktif atau API gagal, pilihan yang sesuai tetap ditampilkan langsung dari katalog.

Setelah mengubah `.env`, jalankan `php artisan config:clear` atau bangun ulang cache konfigurasi sesuai cara deployment.
