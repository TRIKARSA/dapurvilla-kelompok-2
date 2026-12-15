# Katalog Menu — kontrak integrasi (Create · Read · Update · Delete)

Admin mengelola katalog lewat panel Filament (`/admin/menus`). Halaman pelanggan membaca katalog yang sama dari database. `config/pricelist.php` hanya dipakai sebagai fallback sebelum migration (§6). Jangan membuat tabel atau model katalog kedua.

| Operasi | Tempat | Jalur penyimpanan |
|---|---|---|
| Create | tombol "Tambah menu" → `CreateMenu` | `MenuCatalog::create()` |
| Read | tabel `ListMenus`; halaman pelanggan lewat `Menu::catalog()` | — |
| Update | tombol "Ubah" → `EditMenu` | `MenuCatalog::update()` |
| Delete | tombol "Hapus" di tabel → dialog konfirmasi | `MenuCatalog::delete()` |

## 1. Tabel (migration `2026_12_16_000007_create_menus.php`)

### `menus`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY` | PK. Tidak bisa diisi atau diubah manual. |
| `code` | `varchar(40)` | `UNIQUE` (`menus_code_key`), pola `^[a-z0-9]+(-[a-z0-9]+)*$`, **tidak bisa diubah**. |
| `name` | `varchar(120)` | Wajib, tidak boleh kosong atau spasi saja. |
| `category` | `varchar(40)` | Salah satu dari `Menu::CATEGORIES`: Nasi Kotak, Nasi Box Thinwall, Nasi Bento, Tumpeng, Snack Box, Gado-Gado. |
| `items` | `jsonb` | Array string (isi paket), default `[]`. Form: maksimal 12 item, masing-masing maksimal 80 karakter. |
| `price` | `bigint` | Constraint `menus_price_rule`, lihat di bawah. |
| `image_path` | `varchar(255)` | Relatif terhadap disk `catalog`: `pricelist/<file>` atau `menu/<file>`. |
| `created_at`, `updated_at` | `timestamptz` | Diisi otomatis. |

### `menu_codes`
Berisi daftar semua kode yang **pernah** diterbitkan (`code` PK, `issued_at`).
- Trigger `menus_reserve_code` mencatat kode setiap kali ada `INSERT` ke `menus`.
- Kode yang sudah pernah dipakai ditolak dengan error `23505 menu_codes_pkey`, **walaupun menunya sudah dihapus**.
- **Baris di tabel ini tidak boleh dihapus.**

### Constraint harga (`menus_price_rule`)

```sql
CHECK (
    (price IS NOT NULL AND price BETWEEN 1 AND 10000000)
    OR (price IS NULL AND code = '10-2' AND id = 29)  -- id diambil saat migration
)
```

- Hanya Tumpeng lama `10-2` (dengan id hasil seed) yang boleh berharga `NULL`. Harga kosong ini ditampilkan sebagai "Harga dikonfirmasi admin".
- Semua menu lain wajib Rp1–Rp10.000.000, termasuk lewat SQL langsung.
- Kode `10-2` tidak akan pernah diterbitkan ulang (lihat `menu_codes`).

### Data awal (seed)
- 35 paket lama disalin ke **konstanta `SEED` di dalam migration**, salinan beku dari `config/pricelist.php` saat migration dibuat.
- `up()` dan `down()` tidak membaca config. Jadi mengubah atau menghapus `config/pricelist.php` tidak memengaruhi migration.
- Config masih dipakai untuk dua hal:
  - fallback halaman pelanggan selama migration belum dijalankan (§6);
  - sebagai referensi lama.

## 2. Model, service, dan policy

### `App\Models\Menu`
- **Mass assignment:** `$fillable` berisi `name`, `category`, `items`, `price`, `image_path`. `code` sengaja tidak termasuk.
- **Konstanta:** `CATEGORIES`, `MAX_PRICE` (10.000.000), `MAX_ORDER_LABEL` (240), dan `PRICE_ON_REQUEST_CODE` (`'10-2'`).
- **`orderLabel($category, $items, $name)`:** menghasilkan teks yang disalin ke `orders.item`, yaitu `kategori · item1, item2`, atau `kategori · nama` jika isi paket kosong.
- **`allowsPriceOnRequest()`:** bernilai true hanya untuk baris `10-2` yang sudah tersimpan di database.
- **Hook `saving`:**
  - menolak harga `NULL` untuk menu selain di atas, dengan `ValidationException` pada field `price`;
  - menolak label lebih dari 240 karakter, dengan `ValidationException` pada field `items`.
- **Hook `updating`:** menolak perubahan `code` dengan `LogicException`.
- **`$menu->image_url`:** URL publik gambar, atau gambar pengganti jika file hilang.
- **`Menu::catalog()`:** katalog dalam bentuk `code => [name, category, items, price, image_url]`. Ini satu-satunya sumber katalog untuk halaman pelanggan dan keranjang.
- **`Menu::tableExists()`:** bernilai false selama migration belum dijalankan.

### `App\Services\MenuCatalog`
Semua perubahan katalog lewat service ini, bukan lewat `$menu->save()` atau `->delete()` langsung, karena di sinilah kode dan foto ditangani.

**`create(array $data)`**
- Satu-satunya jalur pembuatan menu, dan fungsi inilah yang mengisi `code`.
- Jika penyimpanan gagal, foto `menu/…` yang baru diunggah ikut dihapus, kecuali file itu dipakai menu lain.

**`update(Menu $menu, array $data)`**
- Satu-satunya jalur penyimpanan halaman Edit. Update berjalan dalam satu transaksi, dan `code` tidak pernah berubah.
- Baris menu dikunci (`SELECT … FOR UPDATE`) selama transaksi. Jika menu sudah dihapus admin lain, update gagal dengan `ModelNotFoundException` dan foto barunya dibersihkan.
- Foto baru hanya diterima jika berupa file yang benar-benar ada di `menu/` dan tidak dipakai menu lain. Path lain (`pricelist/…`, `..`, file tidak dikenal, foto milik menu lain) ditolak dengan `ValidationException`, dan tidak ada file yang dihapus.
- Foto lama dihapus lewat `DB::afterCommit`, yaitu hanya setelah update tersimpan. Syaratnya: path diawali `menu/` dan tidak ada menu lain yang masih memakainya. Foto `pricelist/` tidak pernah dihapus.
- Jika update gagal, perubahan di-rollback, foto lama tetap dipakai, dan foto baru yang sudah terunggah dihapus.

**`delete(Menu $menu)`** — hard delete
- Menghapus baris `menus` dalam satu transaksi. Baris `menu_codes` **tidak** dihapus, sehingga kodenya tidak pernah diterbitkan lagi.
- Foto dihapus lewat `DB::afterCommit`, hanya jika path-nya `menu/<file>` dan tidak dipakai menu lain. Foto `pricelist/` tidak pernah dihapus.
- Jika transaksi gagal, menu dan fotonya tetap ada.
- Soft delete sengaja tidak dipakai: pesanan tidak punya relasi ke `menus`, dan `menu_codes` sudah menjaga kode lama. Jadi tidak ada data yang perlu dipulihkan.

**Penghapusan file (dipakai ketiga operasi)**
- Path divalidasi dengan pola `^menu/[A-Za-z0-9_-][A-Za-z0-9._-]*$`: tanpa subfolder, tanpa `..`, dan tidak pernah `pricelist/`. Pola ini sama dengan CHECK `image_path` di database.
- Penghapusan file tidak pernah melempar error. Jika file gagal dihapus, operasi database tetap dianggap berhasil, dan kejadiannya dicatat di log (`Foto menu tidak dapat dihapus.`). File yang tertinggal tidak berbahaya dan bisa dibersihkan manual.

### `App\Policies\MenuPolicy`

| Ability | Status | Keterangan |
|---|---|---|
| `viewAny`, `view`, `create`, `update`, `delete` | `$user->is_admin` | |
| `deleteAny` | `false` | Tidak ada hapus massal. `DeleteBulkAction` bawaan Filament memanggil `$record->delete()` langsung dan melewati penanganan foto `MenuCatalog`. |
| `restore`, `restoreAny`, `forceDelete`, `forceDeleteAny`, `replicate`, `reorder` | `false` | Tidak dipakai untuk menu. |

> **Jangan menghapus method policy.** Jika sebuah method tidak ada, Filament justru **mengizinkan** aksinya (`vendor/filament/filament/src/helpers.php`).

Filament memeriksa policy dengan user dari guard panel `admin` (`Filament::auth()->user()`), di server, untuk setiap request:
- halaman Create dan Edit memeriksa `create`/`update` saat dibuka **dan** saat disimpan;
- tombol Hapus memeriksa `delete`; untuk non-admin tombolnya disembunyikan, dan panggilan Livewire langsung (`mountAction`/`callMountedAction`) diabaikan.

Akses panel juga dijaga oleh `canAccessPanel()` (`is_admin`) dan middleware 2FA admin.

## 3. Aturan `code`
- **Pembuatan:** `Str::slug(name)` (atau `menu` jika hasilnya kosong), lalu dipilih yang pertama **belum pernah diterbitkan** menurut `menu_codes`: `slug`, `slug-2`, `slug-3`, dan seterusnya.
  - Panjang total selalu maksimal 40 karakter. Slug dasar dipotong sesuai panjang suffix, misalnya 38 karakter untuk `-2` dan 36 karakter untuk `-100`.
- **Pembuatan bersamaan:**
  - Setiap percobaan memakai transaksi sendiri (atau savepoint jika ada transaksi luar) dan mengambil `pg_advisory_xact_lock`.
  - Jika tetap terjadi 23505 pada `menu_codes_pkey` atau `menus_code_key`, transaksi atau savepoint di-rollback dulu, lalu dicoba lagi maksimal 5 kali.
- **Tidak bisa diubah (immutable):**
  - Form bersama tidak punya field `code`, dan `code` tidak ada di `$fillable`.
  - Model menolak perubahan `code`.
  - Trigger database `menus_identity_immutable` menolak `UPDATE` pada `id` atau `code`.
  - Saat nama menu diedit, `code` tetap sama. Jangan menambahkan field `code` atau membuat ulang slug saat edit.
- **Tidak pernah dipakai ulang:** kode milik menu yang dihapus tetap tercatat di `menu_codes`. Akibatnya, keranjang lama dan link `#paket-…` tidak akan menunjuk ke menu lain. Membuat menu baru dengan nama yang sama menghasilkan suffix baru (`slug-2`, dan seterusnya).

## 4. Filament
File berada di `app/Filament/Resources`, mengikuti pola datar seperti `OrderResource`:
- **`MenuResource.php`:**
  - form bersama (`form()`) untuk Create dan Edit;
  - tabel: foto, kode, nama, kategori, harga, tanggal dibuat, serta tombol "Ubah" dan "Hapus";
  - halaman `index`, `create`, dan `edit` di `getPages()`;
  - `canAccess()` bernilai false selama tabel belum ada.
- **`ListMenus.php`:** daftar menu (terbaru di atas) dan tombol "Tambah menu".
- **`CreateMenu.php`:** `handleRecordCreation()` memanggil `MenuCatalog::create()`.
- **`EditMenu.php`:** halaman "Ubah Menu" (`/admin/menus/{record}/edit`, tombol "Ubah" di tabel). `handleRecordUpdate()` memanggil `MenuCatalog::update()`. Jika gagal, form kembali menunjuk foto lama dan admin mendapat notifikasi.

- **Tombol "Hapus"** (`DeleteAction` di tabel): membuka dialog "Hapus menu …?" dengan tombol batal, lalu memanggil `MenuCatalog::delete()`. Hasilnya notifikasi "Menu berhasil dihapus." atau "Gagal menghapus menu. Menu dan fotonya tetap tersimpan."

Aturan form bersama:
- `price` wajib diisi, **kecuali** pada record `10-2` (`required(fn (?Menu $record) => !$record?->allowsPriceOnRequest())`). Dengan begitu, halaman Edit bisa mengosongkan atau mengisi harga `10-2` tanpa membuka celah harga kosong untuk menu lain.
- Foto harus benar-benar bisa dibaca sebagai gambar: JPG, PNG, atau WebP, maksimal 2 MB, dan lolos aturan `dimensions`.
- `preventFilePathTampering()` aktif: di halaman Edit, path foto yang dikirim browser hanya diterima jika sama dengan path milik record itu sendiri.
- Isi paket maksimal 12 item dan masing-masing maksimal 80 karakter, ditambah batas label pesanan 240 karakter. Aturan ini berlaku untuk Create dan Edit.

### Batas yang diketahui
- `name` berdiri sendiri: jika isi paket diedit, nama **tidak** ikut berubah.
- Tidak ada optimistic locking: jika dua admin mengedit teks menu yang sama bersamaan, simpanan terakhir yang menang. Untuk foto, form yang sudah usang ditolak, karena path foto lamanya bukan lagi milik record.

## 5. Pesanan lama aman
- `orders` tidak punya relasi ke `menus`.
- Keranjang menyimpan teks `Menu::orderLabel(...)`. Checkout menyalin teks itu ke `orders.item`, dan harga ditetapkan admin saat konfirmasi.
- Karena itu, mengubah harga, nama, atau isi paket, maupun menghapus menu, **tidak mengubah** pesanan, invoice, atau kuitansi lama.
- Keranjang (session) yang berisi menu yang sudah dihapus tetap tampil dan tetap bisa checkout dengan teks yang tersimpan. Hanya pengubahan jumlah porsinya yang mengembalikan 404, dan menu itu tidak bisa ditambahkan lagi.
- Menu yang dihapus langsung hilang dari beranda, katalog (termasuk filter kategori dan pencarian), kalkulator, dan konsultasi, karena semuanya membaca `Menu::catalog()` setiap request.

## 6. Sebelum migration dijalankan (fallback)
Selama tabel `menus` belum ada (misalnya database pengembangan yang belum di-migrate):
- Beranda, katalog, keranjang, kalkulator, dan konsultasi tetap berjalan dari `config/pricelist.php`.
- Menu "Katalog Menu" tidak muncul di panel admin, dan halaman menu admin mengembalikan 403.

Setelah `php artisan migrate`, semua halaman otomatis membaca tabel `menus`.

### Langkah migration
1. Backup dulu (§7).
2. Pastikan `DB_DATABASE` mengarah ke database yang dimaksud. Variabel shell menang atas `.env`, misalnya `$env:DB_DATABASE='dapurvilla_test'` di PowerShell.
3. `php artisan migrate --path=database/migrations/2026_12_16_000007_create_menus.php`

**Database yang sudah menjalankan versi lama 000007** (tanpa `menu_codes`; saat ini `dapurvilla_test` dan `dapurvilla_report`): `migrate` menganggap migration ini sudah selesai, jadi perlu di-rollback dulu.
1. Backup database itu.
2. `php artisan migrate:rollback --path=database/migrations/2026_12_16_000007_create_menus.php`. Rollback hanya berjalan jika katalognya masih persis seed (§8); jika ditolak, tidak ada yang berubah.
3. `php artisan migrate --path=database/migrations/2026_12_16_000007_create_menus.php`.

Langkah ini belum dijalankan pada kedua database tersebut dan memerlukan persetujuan. Jangan pernah menjalankannya pada `dapurvilla` tanpa persetujuan.

## 7. Gambar, deployment, dan backup
- **Disk `catalog`** (`config/filesystems.php`): root `public/images`, URL `APP_URL/images`. `APP_URL` harus sesuai alamat aplikasi agar pratinjau Filament benar.
- **`public/images/pricelist/`:** foto 35 paket lama, **di-commit** ke git.
- **`public/images/menu/`:** foto unggahan admin (nama acak), **masuk `.gitignore`**. Akibatnya:
  - Clone baru dan laptop anggota lain tidak punya foto-foto ini. Menu barunya juga hanya ada di database tempat menu itu dibuat.
  - Jika file hilang, halaman pelanggan menampilkan gambar pengganti.
  - Di server, folder ini harus berada di penyimpanan persisten.
  - **Backup = dump tabel `menus` dan `menu_codes` + salinan folder `public/images/menu/`, diambil bersamaan**, misalnya:
    - `pg_dump -h 127.0.0.1 -U postgres -t menus -t menu_codes -Fc -f menus.dump <database>`
    - salin folder `public/images/menu/` ke lokasi backup yang sama.
  - Restore keduanya bersama, supaya `image_path` di database cocok dengan file yang ada.

## 8. Rollback
- `down()` menghapus **seluruh** tabel `menus` dan `menu_codes`.
- Sebagai pengaman, `down()` hanya mau berjalan jika isi katalog **persis sama** dengan `SEED`. Rollback ditolak jika:
  - ada menu baru;
  - ada paket awal yang diubah, termasuk lewat SQL langsung (yang dibandingkan adalah isinya, bukan `updated_at`);
  - ada paket awal yang dihapus;
  - pernah ada menu yang dibuat lalu dihapus.
- Jangan menjalankan `migrate:rollback`, `migrate:fresh`, atau `db:wipe` pada database yang katalognya penting tanpa backup dan persetujuan. `migrate:fresh` dan `db:wipe` tidak melewati pengaman ini.
- Rollback tidak menyentuh pesanan, tetapi foto di `public/images/menu/` akan menjadi file yatim.

## 9. Pengujian
`phpunit.xml` mengarahkan tes ke `dapurvilla_test` secara default, supaya tidak pernah membaca `dapurvilla` dari `.env`. Variabel shell `DB_DATABASE` tetap bisa menggantinya. Setiap tes membuat schema acak di dalam transaksi, menjalankan migration di sana, lalu me-rollback semuanya, sehingga isi database uji tidak berubah.

```powershell
php vendor/bin/phpunit tests/Feature/MenuCreateTest.php tests/Feature/MenuUpdateTest.php tests/Feature/MenuDeleteTest.php
```

- **`MenuCreateTest`:** migration dan seed, constraint harga lewat SQL, aturan `10-2`, `code` immutable dan tidak dipakai ulang, slug dan suffix, retry 23505, pengaman rollback, fallback config, validasi form, akses dan 2FA, policy, serta katalog pelanggan (kategori, pencarian, kalkulator, konsultasi, landing).
- **`MenuUpdateTest`:** akses dan panggilan Livewire langsung, perubahan setiap field, `code` tetap, harga `10-2`, batas isi paket dan label, foto (tidak diganti, diganti, gagal, `pricelist/`, foto bersama, path dimanipulasi atau traversal), form yang usang, menu yang sudah dihapus, serta pesanan, pembayaran, dan dokumen yang tetap utuh.
- **`MenuDeleteTest`:** akses dan panggilan Livewire langsung, dialog konfirmasi dan batal, menu hilang dari katalog, kode tetap di `menu_codes` dan tidak dipakai ulang, foto (`pricelist/`, foto bersama, hanya setelah commit, transaksi gagal, file gagal dihapus), pesanan tetap utuh, dan keranjang lama.
- `MenuCatalogFixtures.php` berisi setup bersama untuk tes Update dan Delete.

Uji pembuatan menu yang benar-benar bersamaan (beberapa proses PHP) membutuhkan data yang di-commit, sehingga dijalankan manual pada `dapurvilla_test` dan tidak termasuk dalam PHPUnit.
