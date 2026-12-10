# BinInk

**Program Studi:** Teknik Informatika  
**Mata Kuliah:** Pemrograman Berbasis Kerangka Kerja  
**Kelas:** D

### Anggota kelompok

| No. | Nama | NRP |
|---|---|---|
| 1 | Muhammad Abid Baihaqi Al Faridzi | 5025241133 |
| 2 | William Hans Chandra | 5025241138 |
| 3 | Yoseph Kevin Hendrata | 5025241146 |

## Deskripsi

BinInk merupakan aplikasi manajemen inventaris untuk satu gudang berbasis Laravel 13. Aplikasi ini mengelola master barang dan kategori, mencatat mutasi stok masuk/keluar secara transaksional, melakukan pembatalan (reversal) mutasi, mendukung pencatatan serta persetujuan stok opname, serta menyediakan kartu stok dan laporan yang dapat diekspor ke CSV. Bahasa awal antarmuka adalah Inggris, dengan pemilih bahasa **EN / ID** pada halaman masuk dan halaman internal.

## Fitur dan hak akses

Hak akses dikendalikan melalui Laravel Gate (`manage`, `move-stock`, dan `reports`) berdasarkan peran akun serta status aktif pengguna (`is_active`).

| Peran | Akses dan tanggung jawab |
|---|---|
| Admin | Mengelola master barang (termasuk foto barang), kategori, dan akun pengguna; mencatat mutasi stok dan melakukan reversal; mencatat serta menyetujui stok opname; melihat dasbor, kartu stok, dan seluruh laporan beserta ekspor CSV. |
| Warehouse Staff (Petugas Gudang) | Melihat dasbor, daftar barang, detail barang/kartu stok, dan kategori; mencatat mutasi stok masuk/keluar; serta mencatat hasil stok opname fisik untuk ditinjau admin. |
| Manager (Manajer) | Melihat dasbor, daftar barang, detail barang/kartu stok, dan kategori; melihat detail mutasi; serta mengakses seluruh laporan (saldo stok, riwayat mutasi, kartu stok) dan mengunduh CSV. |

### Rincian fitur

- **Autentikasi dan manajemen sesi:** masuk menggunakan email dan kata sandi dengan pembatasan percobaan login (*rate limiting* 5 percobaan per menit per email dan IP). Middleware `EnsureUserIsActive` otomatis mengeluarkan pengguna yang akunnya dinonaktifkan.
- **Dasbor gudang:** merangkum jumlah SKU aktif, barang habis (*out of stock*), barang menipis (*low stock*), mutasi hari ini, grafik aktivitas mutasi 7 hari terakhir, komposisi kesehatan stok, daftar mutasi terbaru, dan daftar barang yang perlu perhatian.
- **Master barang dan foto:** pencarian berdasarkan SKU atau nama, filter kategori dan status stok (`healthy`, `low`, `out`, `archived`), serta paginasi. SKU otomatis dinormalisasi ke huruf besar dan unik. Admin dapat mengunggah foto barang (JPG, PNG, atau WebP hingga 2 MB) yang disimpan di penyimpanan privat.
- **Kategori barang:** pengelolaan kategori dengan validasi nama unik. Kategori yang masih memiliki barang aktif tidak dapat dinonaktifkan, dan kategori yang masih memiliki barang tidak dapat dihapus.
- **Mutasi stok dan reversal:** pencatatan penerimaan (`in`) dan pengeluaran (`out`) menggunakan penguncian baris database (`lockForUpdate`) serta UUID `request_id` agar idempoten. Saldo tidak dapat menjadi negatif dan satuan barang terkunci setelah memiliki riwayat mutasi. Admin dapat membatalkan mutasi `in`/`out` sekali saja melalui fitur *reversal* dengan alasan wajib.
- **Stok opname (*stock counts*):** petugas atau admin mencatat stok fisik beserta alasan; sistem merekam *snapshot* stok sistem dan ID mutasi terakhir. Saat admin menyetujui, sistem memverifikasi tidak ada mutasi baru sejak pencatatan agar tidak terjadi penyesuaian usang (*stale*), lalu membuat mutasi `adjustment` bila terdapat selisih.
- **Laporan dan ekspor CSV:** menyediakan tiga tab laporan — **Saldo Saat Ini**, **Mutasi Stok**, dan **Kartu Stok** (lengkap dengan saldo awal dan saldo akhir periode) — dengan ekspor *streaming* CSV yang mengamankan karakter awal formula spreadsheet.
- **Pengelolaan pengguna:** admin dapat menambah akun baru (kata sandi minimal 12 karakter) serta mengubah peran atau status aktif pengguna. Sistem mencegah penonaktifan atau penurunan peran admin aktif terakhir.

## Flow apps

1. Admin masuk ke aplikasi, menyiapkan kategori barang, menambahkan master barang beserta stok minimum (dan foto bila ada), serta membuat akun untuk petugas gudang atau manajer.
2. Petugas gudang atau admin membuka menu **Mutasi Stok** untuk mencatat penerimaan (`in`) atau pengeluaran (`out`) barang. Sistem mengunci baris barang, memverifikasi ketersediaan stok, mencatat `stock_before` dan `stock_after`, lalu memperbarui `current_stock`.
3. Jika terjadi kesalahan pencatatan mutasi, admin membuka detail mutasi terkait dan menjalankan **Reverse Movement** dengan alasan wajib sehingga sistem menulis mutasi pembalik (`reversal`) dan mengembalikan saldo tanpa menghapus jejak audit.
4. Secara berkala, petugas gudang atau admin membuka **Stok Opname** untuk memasukkan hasil hitung fisik. Sistem menyimpan *snapshot* stok sistem dan mutasi terakhir pada saat pencatatan.
5. Admin meninjau daftar stok opname dan menekan **Approve**. Jika tidak ada mutasi baru yang menyela, sistem mencatat mutasi `adjustment` sebesar selisih stok fisik terhadap stok sistem.
6. Admin atau manajer memantau kondisi stok melalui **Dashboard**, memeriksa riwayat per barang di **Kartu Stok**, serta membuka **Laporan** untuk memfilter data berdasarkan kategori, status, jenis mutasi, atau rentang tanggal dan mengunduh hasilnya sebagai CSV.

## Tampilan aplikasi

### Halaman autentikasi dan operasional gudang

| Halaman | Route | Isi dan interaksi |
|---|---|---|
| Masuk | `/login` | Form login email & kata sandi, tombol tampilkan kata sandi, dan pemilih bahasa EN / ID. |
| Dashboard | `/` | Ringkasan metrik gudang, grafik mutasi 7 hari, komposisi kesehatan stok, mutasi terbaru, dan daftar perhatian stok. |
| Daftar barang | `/items` | Katalog barang dengan thumbnail foto, pencarian SKU/nama, filter kategori & status stok, serta paginasi. |
| Detail barang & kartu stok | `/items/{item}` | Informasi detail barang, foto ukuran penuh, status stok, dan riwayat kartu stok barang tersebut. |
| Tambah / ubah barang | `/items/create`, `/items/{item}/edit` | Formulir pengelolaan master barang, stok minimum, status aktif/arsip, dan unggah foto (khusus Admin). |
| Mutasi stok | `/movements` | Formulir pencatatan stok masuk/keluar dengan pratinjau stok tersedia serta tabel riwayat mutasi. |
| Detail mutasi | `/movements/{movement}` | Rincian transaksi mutasi, referensi, alasan, serta form **Reverse Movement** (khusus Admin). |
| Stok opname | `/counts` | Pencatatan hitung fisik stok dan daftar riwayat opname beserta tombol persetujuan (khusus Admin). |

### Panel administrasi dan laporan

| Halaman | Route | Fungsi |
|---|---|---|
| Kategori | `/categories` | Daftar kategori beserta jumlah barang, serta tambah, ubah, nonaktifkan, atau hapus kategori (khusus Admin). |
| Laporan | `/reports` | Tiga tab laporan (*Current Balances*, *Stock Movements*, *Stock Card*) dengan filter periode dan unduhan CSV (`/reports/csv`). |
| Pengguna | `/users` | Daftar akun, pembuatan pengguna baru, serta pengaturan peran dan status aktif/nonaktif (khusus Admin). |

## Struktur database

Migrasi membuat tabel MySQL/InnoDB berikut (di samping tabel standar Laravel `cache` dan `jobs`). Kunci asing menggunakan `RESTRICT ON DELETE` untuk menjaga integritas riwayat transaksi, sedangkan indeks unik menjaga keunikan SKU, `request_id`, reversal, dan penyesuaian opname.

| Tabel | Fungsi |
|---|---|
| `users` | Data akun, hash password, peran (`admin`, `warehouse_staff`, `manager`), dan status aktif (`is_active`). |
| `categories` | Master kategori barang dengan nama unik dan status aktif. |
| `items` | Master barang: `category_id`, `sku` unik, nama, satuan, `minimum_stock`, `current_stock`, `is_active`, dan `image_path`. |
| `stock_movements` | Buku besar mutasi (`in`, `out`, `reversal`, `adjustment`), `delta_qty`, `stock_before`, `stock_after`, `posted_at` (presisi mikrodetik), `counterparty`, `reason`, `reference`, UUID `request_id` unik, dan `reversal_of_id` unik. |
| `stock_counts` | Catatan stok opname: `system_stock`, `physical_stock`, `reason`, `snapshot_movement_id`, `approver_id`, `adjustment_id` unik, dan `approved_at`. |

```mermaid
erDiagram
    categories ||--o{ items : groups
    items ||--o{ stock_movements : records
    users ||--o{ stock_movements : posts
    stock_movements |o--o| stock_movements : reverses
    items ||--o{ stock_counts : audited_by
    users ||--o{ stock_counts : submits
    users |o--o{ stock_counts : approves
    stock_movements |o--o{ stock_counts : snapshots
    stock_movements |o--o| stock_counts : adjusts
```

## Tech Stack

- **PHP 8.3 atau lebih baru** dengan ekstensi `pdo_mysql` dan `intl` (serta `pdo_sqlite` untuk suite pengujian umum).
- **Laravel 13** sebagai framework aplikasi, **Composer** untuk manajemen dependensi PHP, **PHPUnit 12.5** untuk pengujian, dan **Laravel Pint** untuk standar gaya kode.
- **MySQL 8.4 (InnoDB)** untuk penyimpanan data dan penguncian transaksi produksi; SQLite in-memory untuk pengujian fitur otomatis.
- **Blade, CSS statis (`public/binink.css`), dan JavaScript statis (`public/binink.js`)** tanpa proses build Node/Vite. Font **IBM Plex Sans** disimpan lokal di `public/fonts/`.
- Izin tulis pada direktori `storage/` (termasuk `storage/app/private/item-photos`) dan `bootstrap/cache/`.

Periksa perangkat lunak yang tersedia:

```bash
php -v
php -m
composer --version
mysql --version
```

## How to Run

Langkah berikut dijalankan dari terminal Ubuntu WSL menggunakan MySQL lokal (atau MySQL XAMPP di Windows) dan server pengembangan Laravel.

### 1. Persiapan proyek

Dari direktori proyek yang berisi `artisan`, pasang dependensi PHP dan siapkan file lingkungan:

```bash
composer install
cp -n .env.example .env
php artisan key:generate
```

Perintah `cp -n` tidak menimpa `.env` yang sudah ada. File `.env` menyimpan konfigurasi dan kredensial lokal; jangan memasukkannya ke repositori.

### 2. Siapkan MySQL

#### Opsi A — MySQL di Ubuntu WSL

```bash
sudo apt update
sudo apt install mysql-server
sudo service mysql start
sudo service mysql status
sudo mysql
```

Di prompt `mysql>`, buat database dan pengguna khusus BinInk (ganti `GANTI_PASSWORD_INI` dengan kata sandi pilihan Anda):

```sql
CREATE DATABASE binink
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
CREATE USER 'binink'@'127.0.0.1' IDENTIFIED BY 'GANTI_PASSWORD_INI';
GRANT ALL PRIVILEGES ON binink.* TO 'binink'@'127.0.0.1';
EXIT;
```

Uji koneksi dari terminal Ubuntu:

```bash
mysql -h 127.0.0.1 -P 3306 -u binink -p binink -e "SELECT DATABASE(), VERSION();"
```

#### Opsi B — Database XAMPP di Windows

Nyalakan layanan **MySQL** di XAMPP, lalu buat database `binink` dan pengguna khusus di phpMyAdmin. Gunakan `127.0.0.1` sebagai `DB_HOST` pada mode jaringan WSL *mirrored*, atau alamat host Windows dari `ip route show default` pada mode NAT (pastikan akun MySQL mengizinkan koneksi dari WSL).

### 3. Konfigurasi aplikasi

Edit `.env` dan sesuaikan pengaturan database serta URL aplikasi (ganti port bila menjalankan di port selain `8000`, misalnya `8010`):

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8010
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=binink
DB_USERNAME=binink
DB_PASSWORD="GANTI_PASSWORD_INI"
```

### 4. Migrasi, seed, dan jalankan

```bash
php artisan config:clear
php artisan migrate
php artisan db:seed
php artisan serve --host=127.0.0.1 --port=8010
```

Biarkan terminal server tetap berjalan dan buka **http://127.0.0.1:8010/login** di browser. Tekan `Ctrl+C` di terminal untuk menghentikan server.

> **Catatan pemecahan masalah:**
> - **404 Not Found:** pastikan `artisan serve` dijalankan dari direktori proyek dan alamat port di browser sama dengan yang dicetak Artisan.
> - **Connection refused / SQLSTATE [2002]:** pastikan layanan MySQL berjalan (`sudo service mysql status`) dan host/port di `.env` benar.
> - **Access denied:** periksa kredensial database lalu jalankan `php artisan config:clear`.
> - **Tampilan lama:** tekan `Ctrl+F5` di browser atau jalankan `php artisan view:clear`.

## Seeding

`DemoSeeder` hanya berjalan pada lingkungan `local` atau `testing` dan bersifat idempoten (dapat dijalankan ulang tanpa menimpa akun, kata sandi, barang, maupun mutasi yang sudah ada). Seeder menyiapkan **3 akun**, **3 kategori** (*Office supplies*, *IT accessories*, *Warehouse supplies*), **6 barang** (`ATK-001`, `ATK-002`, `IT-001`, `IT-002`, `WH-001`, `WH-002`), dan **12 contoh mutasi** awal (penerimaan dan pengeluaran).

| Peran | Email demo |
|---|---|
| Admin | `admin@binink.example` |
| Warehouse Staff | `warehouse_staff@binink.example` |
| Manager | `manager@binink.example` |

Secara default, `DemoSeeder` membuat kata sandi acak dan menampilkannya di terminal saat akun baru dibuat. Anda juga dapat menetapkan kata sandi khusus (12–72 karakter) melalui variabel lingkungan `BININK_DEMO_PASSWORD`:

```bash
BININK_DEMO_PASSWORD="kata-sandi-demo-minimal-12-karakter" php artisan db:seed
```

Untuk menyiapkan database kosong tanpa data demo, buat akun administrator secara interaktif menggunakan perintah:

```bash
php artisan binink:admin
```

Untuk mencoba alur demo: buka kartu **Low Stock** di dasbor, pilih SKU `ATK-001` (*A4 Paper*), lalu lihat **Stock Card** (saldo awal demo 2 dari penerimaan 20 dan pengeluaran 18). Sebagai Admin, buka detail pengeluaran tersebut dan jalankan **Reverse Movement** untuk mengembalikan saldo menjadi 20.

## Struktur proyek dan alur MVC

```text
InventoryKu/
├── app/
│   ├── Http/
│   │   ├── Controllers/         # pengendali permintaan (Dashboard, Item, Category, Movement, StockCount, Report, User, Session, Locale)
│   │   └── Middleware/          # EnsureUserIsActive dan SetLocale
│   ├── Models/                  # User, Category, Item, StockMovement, StockCount
│   ├── Providers/               # definisi Gate RBAC (manage, move-stock, reports)
│   ├── Queries/                 # InventoryQueries (filter barang, mutasi, tren 7 hari, saldo awal)
│   └── Services/                # StockMovementService (transaksi ledger, lockForUpdate, idempotensi)
├── bootstrap/                   # inisialisasi aplikasi & registrasi middleware web
├── config/                      # konfigurasi Laravel & peta foto demo (item-photos.php)
├── database/
│   ├── migrations/              # skema tabel users, categories, items, stock_movements, stock_counts
│   └── seeders/                 # DatabaseSeeder dan DemoSeeder
├── lang/                        # terjemahan antarmuka & validasi (en dan id)
├── public/                      # document root, binink.css, binink.js, logo SVG, font lokal
├── resources/views/             # tampilan Blade (binink/, components/, errors/)
├── routes/                      # web.php (rute HTTP) dan console.php (perintah binink:admin)
├── screenshots/                 # dokumentasi tangkapan layar aplikasi
├── storage/                     # log, cache, dan foto unggahan privat (storage/app/private/item-photos)
├── tests/                       # Feature tests dan Integration concurrency test (MySQL InnoDB)
├── composer.json                # dependensi PHP dan skrip pengujian
└── artisan                      # CLI Laravel
```

Route di `routes/web.php` mengarahkan permintaan ke controller setelah melewati middleware autentikasi, status aktif, locale, dan Gate peran. Controller mendelegasikan operasi baca kompleks ke `InventoryQueries` dan operasi penulisan stok ke `StockMovementService` agar seluruh perubahan saldo berjalan dalam transaksi database yang aman terhadap konkurensi. Hasilnya dirender langsung oleh view Blade dengan gaya dari `public/binink.css`.

## Penyimpanan, keamanan, dan batasan

- **Autentikasi & RBAC:** kata sandi di-hash, seluruh form dilindungi token CSRF, percobaan login dibatasi maksimal 5 kali per menit, dan akun nonaktif otomatis dikeluarkan. Admin aktif terakhir tidak dapat diturunkan perannya maupun dinonaktifkan.
- **Integritas buku besar stok:** `current_stock` dilarang diubah langsung lewat form barang (`prohibited`); seluruh perubahan stok wajib melalui `StockMovementService` di dalam transaksi `DB::transaction` dengan `lockForUpdate()`. Setiap mutasi membawa UUID `request_id` unik untuk mencegah duplikasi saat permintaan dikirim ulang.
- **Perlindungan stok opname & ekspor CSV:** persetujuan opname menolak penyesuaian bila terjadi mutasi baru setelah *snapshot* dibuat. Ekspor CSV melakukan sanitasi terhadap karakter awal formula (`=`, `+`, `-`, `@`, tab, newline) untuk mencegah *CSV formula injection*.
- **Foto barang privat:** foto unggahan (JPG, PNG, WebP maksimal 2 MB) disimpan di `storage/app/private/item-photos` dan disajikan melalui endpoint terautentikasi `/items/{item}/photo` dengan header `Cache-Control: private, no-cache` dan `X-Content-Type-Options: nosniff`. Sertakan direktori ini pada penyimpanan persisten dan cadangan data saat deployment.
- **Deployment produksi:** arahkan *document root* ke `public/`, aktifkan HTTPS, set `APP_DEBUG=false`, `APP_URL` sesuai domain publik, dan `SESSION_SECURE_COOKIE=true`. Target database produksi adalah MySQL 8.4 InnoDB.

### Kredit foto demo

Foto ilustrasi demo dimuat dari Wikimedia Commons melalui browser (dan menampilkan ikon barang cadangan saat offline atau gagal dimuat):

| SKU | Foto | Kredit dan lisensi |
|---|---|---|
| `ATK-001` | [Kertas A4](https://commons.wikimedia.org/wiki/File:80_GSM_A4_PAPER.jpg) | Nitol Paper, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| `ATK-002` | [Pulpen hitam](https://commons.wikimedia.org/wiki/File:Black_pen.jpg) | Petsamu19, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| `IT-001` | [Kabel USB-C](https://commons.wikimedia.org/wiki/File:USB_Type_C.jpg) | FarGah1, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| `IT-002` | [Mouse nirkabel](https://commons.wikimedia.org/wiki/File:Microsoft-wireless-mouse.jpg) | Evan-Amos, domain publik |
| `WH-001` | [Lakban kemasan](https://commons.wikimedia.org/wiki/File:Box_Sealing_Tape_Large_Roll.jpg) | Imsquare22, domain publik |
| `WH-002` | [Kardus pengiriman](https://commons.wikimedia.org/wiki/File:Cardbord_box_001.jpg) | Renmontom, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

## Pengujian

Suite pengujian umum menggunakan SQLite di memori untuk memeriksa alur HTTP, validasi, RBAC, foto barang, seeder, dan integritas data:

```bash
composer test
vendor/bin/pint --test
```

Untuk menguji konkurensi transaksi paralel secara nyata pada MySQL InnoDB (`tests/Integration/MySqlStockConcurrencyTest.php`), siapkan database MySQL **terpisah** dengan nama berakhiran `_test` (misalnya `binink_test`), jalankan migrasi, lalu jalankan suite `Integration`:

```bash
DB_DATABASE=binink_test php artisan migrate
BININK_MYSQL_TEST_DATABASE=binink_test composer test -- --testsuite Integration
```

Suite integrasi membaca variabel `BININK_MYSQL_TEST_HOST`, `BININK_MYSQL_TEST_PORT`, `BININK_MYSQL_TEST_USERNAME`, dan `BININK_MYSQL_TEST_PASSWORD` jika berbeda dari default `127.0.0.1:3306` dan pengguna `binink`. Skenario konkurensi memastikan dua pengeluaran paralel masing-masing 8 dari saldo 10 menghasilkan tepat satu transaksi berhasil, satu ditolak, saldo akhir 2, dan pengiriman ulang permintaan yang berhasil tidak menulis mutasi kedua.

### Daftar penerimaan MVP

- Pengujian responsivitas pada lebar 320 px, 768 px, dan 1280 px (Login, Barang, Mutasi) serta navigasi penuh menggunakan keyboard.
- Pengeluaran melebihi stok menampilkan pesan kesalahan pada kolom jumlah dengan nilai input tetap dipertahankan; referensi di **Kartu Stok** cocok dengan detail mutasi dan ekspor CSV pada periode yang sama.
- Pengujian performa staging menargetkan persentil ke-95 di bawah 2 detik untuk daftar barang dan laporan mutasi berpaginasi pada 5.000 SKU dan 50.000 mutasi.

## Dokumentasi

**Halaman masuk**

![Halaman masuk BinInk dengan pemilih bahasa EN dan ID](screenshots/01-login.png)

**Dashboard gudang**

![Dashboard BinInk dengan ringkasan SKU, grafik mutasi 7 hari, kesehatan stok, dan daftar perhatian](screenshots/02-dashboard.png)

**Daftar barang**

![Katalog barang lengkap dengan thumbnail foto, kategori, stok, dan status](screenshots/03-daftar-barang.png)

**Filter stok menipis**

![Daftar barang yang difilter berdasarkan status Low Stock](screenshots/04-filter-stok-menipis.png)

**Detail barang dan kartu stok**

![Detail SKU ATK-001 beserta foto barang dan riwayat kartu stok](screenshots/05-detail-barang-kartu-stok.png)

**Form tambah barang**

![Formulir penambahan barang baru beserta unggah foto barang](screenshots/06-tambah-barang.png)

**Pengelolaan kategori**

![Halaman pengelolaan kategori barang oleh admin](screenshots/07-kategori.png)

**Mutasi stok**

![Formulir pencatatan mutasi stok masuk atau keluar dan riwayat mutasi terbaru](screenshots/08-mutasi-stok.png)

**Detail mutasi dan reversal**

![Detail transaksi mutasi stok lengkap dengan formulir Reverse Movement](screenshots/09-detail-mutasi.png)

**Stok opname**

![Halaman pencatatan hitung fisik stok opname dan daftar persetujuan](screenshots/10-stok-opname.png)

**Laporan saldo stok**

![Laporan saldo stok saat ini dengan filter kategori, status, dan tombol unduh CSV](screenshots/11-laporan-saldo.png)

**Laporan kartu stok**

![Laporan kartu stok per barang yang menampilkan saldo awal, riwayat mutasi, dan saldo akhir](screenshots/12-laporan-kartu-stok.png)

**Pengelolaan pengguna**

![Halaman manajemen akun pengguna, peran, dan status aktif oleh admin](screenshots/13-pengguna.png)

**Dashboard pada layar ponsel**

![Tampilan responsif dashboard BinInk pada viewport ponsel](screenshots/14-dashboard-ponsel.png)

---

[Lihat spesifikasi](docs/RESEARCH.md) · [Desain antarmuka](docs/DESIGN.md) · [Implementation plan](docs/superpowers/plans/2026-12-10-binink-implementation.md)
