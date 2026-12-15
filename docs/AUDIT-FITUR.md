# Audit fitur Dapur Villa

Audit kode per 15 Desember 2026. Acuan mencakup percakapan kebutuhan, sitemap pada `Project PPWA.pdf`, dan kebutuhan K1–K5 dari `PROJECT PPWA CATERING.pdf` di ZIP sumber. Alur yang berlaku menggunakan aplikasi untuk pemesanan dan WhatsApp untuk kontak langsung pemilik.

| Prioritas | Kebutuhan | Kondisi dan tindak lanjut |
| --- | --- | --- |
| Utama | Katalog, isi paket, foto, dan harga | Katalog publik dan pelanggan tersedia dari pricelist. Admin belum dapat mengelola menu, foto, visibilitas, atau harga dari panel. Pindahkan pengelolaan katalog ke PostgreSQL dan gunakan identitas paket yang stabil pada keranjang. Harga dan isi pesanan historis harus tetap mengikuti snapshot transaksi. |
| Utama | Pemesanan dari ponsel | Katalog, keranjang, jadwal, alamat, dan pengambilan sendiri tersedia. Periksa alur katalog hingga checkout pada layar kecil dengan akun dan data nyata. |
| Utama | Operasional pesanan | Filament mendukung konfirmasi harga, perubahan status, pembatalan, dan ringkasan jadwal hari ini. Kalender dan filter rentang tanggal admin belum tersedia. Pencatatan pesanan manual belum tersedia. |
| Utama | Detail pesanan dan dokumen admin | Detail, histori, pembayaran, invoice, dan kuitansi tersedia. Audit ini memperbaiki akses yang sebelumnya mengarah ke area pelanggan. Aksi perubahan status tetap berada di daftar Filament. |
| Utama | Pembayaran dan dokumen | Bukti privat, pembayaran manual sebagian, verifikasi admin, dan dokumen finansial tersedia. Midtrans Sandbox menambah pembayaran otomatis untuk sisa tagihan. Uji transaksi nyata di Sandbox setelah Server Key dan webhook dikonfigurasi. |
| Menengah | Pelacakan dan notifikasi | Tersedia di dalam aplikasi. Status pesanan dan status pembayaran terpisah. Pelanggan mengonfirmasi penerimaan setelah syarat pemenuhan. |
| Menengah | Pengaturan operasional | Kontak dan metode pembayaran dikelola lewat konfigurasi. Pengaturan jam, hari tutup, minimum pesanan, dan batas kapasitas belum dapat dikelola melalui panel. Konfirmasikan aturan dengan pemilik sebelum memberlakukan pembatasan. |
| Menengah | Login dan pemulihan akun | Login email atau Google, bcrypt, 2FA opsional, dan kode pemulihan sekali pakai tersedia. Alur lupa kata sandi dan pengelolaan perangkat autentikator belum terlihat di aplikasi. |
| Tambahan | Bahan baku dan laporan | Dasbor menampilkan arus kas pesanan untuk 7 atau 30 hari. Persediaan bahan baku, biaya operasional, dan ekspor laporan belum tersedia. Konfirmasi lingkup dan kebutuhan pengguna sebelum implementasi. |

Area pelanggan memakai Blade, Livewire, dan Tailwind CSS 4 melalui Vite. Panel admin memakai Filament dengan tema Tailwind. Layar keamanan memakai bundle Vite yang sama. Landing page publik dan footer masih memiliki CSS tersendiri. Dokumen PDF dan cetak memiliki stylesheet khusus untuk ukuran kertas.

Perubahan audit ini diverifikasi dengan build Vite, kompilasi Blade, dan registrasi rute. Pemeriksaan dashboard melalui browser dengan data PostgreSQL belum dapat dilakukan karena database lokal tidak terjangkau dari sesi audit.

## Login dan dasbor

- Pelanggan dan admin memakai satu halaman masuk. Google dan kata sandi membuka dasbor berdasarkan peran akun. Pesan kesalahan tetap muncul pada halaman masuk bersama.
- Pesanan yang tersimpan sebelum login sebelumnya muncul di bawah ringkasan dasbor dan tidak membawa semua isian. Sekarang bagian lanjut checkout tampil paling atas dan membawa pilihan alamat, jadwal, serta catatan.
- Ringkasan pelanggan sebelumnya menampilkan pesanan aktif dalam beberapa bagian sekaligus. Pesanan berikutnya, pesanan aktif lainnya, dan pesanan yang telah selesai atau dibatalkan sekarang memiliki tempat berbeda.
- Antrean konfirmasi dan verifikasi tampil sebelum grafik arus kas pada dasbor admin. Grafik tetap tampil ketika saldo nol, dengan rentang 7 dan 30 hari.
