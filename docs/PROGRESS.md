# DapurVilla Customer Dashboard — Progress

Tanggal pembaruan: 6 Desember 2026

## Cakupan yang sudah diintegrasikan

- Layout pelanggan responsif dengan logo DapurVilla, pencarian, ringkasan keranjang, notifikasi, profil, navigasi desktop, dan drawer mobile.
- Halaman masuk dan daftar memakai komponen form responsif bertema DapurVilla, validasi yang terlihat, dan tombol Google OAuth.
- Bagian “Cara memesan” pada landing page dipindah tepat setelah hero dan diperbesar menjadi empat langkah yang mudah dipindai, termasuk tata letak satu kolom di ponsel.
- Beranda pelanggan mengambil nama, statistik, tagihan, jadwal, pesanan aktif, dan riwayat langsung dari PostgreSQL.
- Halaman pesanan mendukung pencarian, kelompok status, rentang tanggal, pagination, detail, pengulangan pesanan, dan linimasa status bertimestamp. Tahap pengiriman tidak ditampilkan untuk ambil sendiri.
- Pembayaran pelanggan mendukung pembayaran sebagian maupun penuh, unggah bukti privat, riwayat, dan status yang hanya dapat diubah admin melalui verifikasi atau penolakan.
- Dokumen invoice dan kuitansi tersedia berdasarkan snapshot transaksi. Kuitansi pembayaran tersedia segera setelah verifikasi admin, tanpa menunggu penyelesaian pemenuhan pesanan. Tersedia PDF, pratinjau cetak, dan lebar termal 58/80 mm.
- Profil Google, pelengkapan nama dan telepon, alamat pelanggan (termasuk alamat utama), katalog, keranjang, kalkulator, dan notifikasi database.
- Route pelanggan dilindungi autentikasi dan middleware peran pelanggan. Policy memeriksa kepemilikan pesanan, pembayaran, dokumen, dan alamat. Bukti pembayaran disimpan di disk privat; endpoint bukti dibatasi untuk admin.
- Identitas alamat pada pesanan dan dokumen merupakan snapshot historis; perubahan alamat profil tidak mengubah transaksi lama.

## Basis data dan pengoperasian

Jalankan `php artisan migrate` untuk menerapkan migrasi dashboard. Pastikan disk lokal privat berada di luar `public/`. Pengaturan kontak pemilik dan metode pembayaran dapat diberikan melalui konfigurasi lingkungan; jangan menaruh rahasia di repository. Contoh variabel tersedia di `.env.example`.

Dashboard menggunakan Blade, Livewire, Alpine dari Livewire, Tailwind CSS 4, dan Vite. Style dashboard lama sudah dipindahkan ke entry Tailwind; variabel warna dan font DapurVilla menjadi token theme, sedangkan layout, komponen, dan breakpoint dirakit ke bundle Vite. Jalankan `npm ci` lalu `npm run build` untuk produksi atau `npm run dev` saat mengembangkan. Ikon memakai SVG lokal.

## Verifikasi

- `npm run build`: lulus setelah migrasi ke Tailwind/Vite.
- `composer test`: lulus setelah migrasi asset; suite PostgreSQL dan 10 tes PHPUnit (119 assertions).
- Migrasi dashboard berhasil diterapkan ke database PostgreSQL lokal.
- Perlu verifikasi visual browser akhir pada 1440, 1280, 768, dan 390 piksel. Screenshot referensi dan hasil aplikasi akan disimpan di `/tmp` selama sesi QA, bukan sebagai data transaksi aplikasi.

## Batas cakupan

Integrasi pembayaran mencatat bukti dan menunggu keputusan admin; tidak memproses transfer otomatis. Pelacakan hanya memakai histori status aplikasi dan tidak menggunakan GPS. Detail rekening/metode pembayaran hanya muncul jika dikonfigurasi.

## Panel admin mengikuti referensi HTML (7 Desember 2026)
- Tema Filament memakai cokelat, emas, krem, DM Sans, dan Lora dari referensi `DapurVilla _ Admin.html`.
- Dashboard menampilkan ringkasan, pembayaran terverifikasi tujuh hari, pesanan terbaru, jadwal produksi hari ini, dan pengingat dari PostgreSQL.
- Login bersama tetap melalui `/login`. Navigasi memakai fitur operasional yang tersedia, tanpa menyalin transaksi simulasi atau localStorage prototype.
- Build Vite dan cache Blade berhasil; PHPUnit: 13 tes, 143 assertion, termasuk render dashboard setelah login Google admin.
- Pemeriksaan screenshot browser belum dilakukan. Menu tambahan dalam prototype yang belum didukung backend belum ditambahkan.

## Revisi tampilan dashboard

- Dasbor admin mengutamakan antrean konfirmasi dan verifikasi, pencarian, pesanan terbaru, dan jadwal produksi. Tautan antrean membuka tab Filament sesuai status.
- Beranda pelanggan mengutamakan pesanan berikutnya, pelacakan, dan sisa tagihan. Navigasi pelanggan memakai tata letak yang sama di seluruh halaman akun.
- Build Vite dan 13 tes Laravel lulus. Kedua dashboard diperiksa di Chrome pada lebar 1440, 1280, 768, dan 390 piksel menggunakan data contoh di PostgreSQL.
