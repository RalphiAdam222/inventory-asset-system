# Inventory & Asset Management System

Sistem inventaris & manajemen aset untuk tim IT / kantor — mencatat aset
(laptop, monitor, printer, perangkat jaringan, furniture), memantau kondisi
dan stoknya, mencatat peminjaman dan pengembalian, menandai peminjaman yang
terlambat, dan mengekspor daftar aset ke Excel/CSV. Dibangun dengan
**Laravel 13, PHP 8.3, MySQL, Blade + Tailwind CSS**.

> Portofolio oleh **Ralphi Adam Subekti** — S1 Informatika, Universitas Telkom
> (2025). Dibuat sebagai proyek praktik Admin / IT Support: pencatatan aset,
> alur peminjaman, peran, riwayat aktivitas, dan laporan export.
>
> Status: **kode awal v1, jalan secara lokal, belum di-deploy.**
> Proyek ini adalah **proyek portofolio yang dibuat 6 Desember 2026, bukan
> pengalaman kerja di perusahaan mana pun.**
> Akun demo di bawah ini hanya untuk demo lokal — ganti password sebelum deploy.

## Fitur (v1)

- **Peran:** User, Staff, Admin (dicek middleware + policy)
- **Aset:** CRUD lengkap; kode aset otomatis `AST-0001`, `AST-0002`, …
- **Kategori:** Laptop, Monitor, Printer, Network, Furniture, Other
- **Kondisi & status:** Baik / Rusak Ringan / Rusak Berat / Perlu Perawatan;
  Tersedia / Dipinjam / Perawatan / Rusak / Dihapus
- **Peminjaman:** catat siapa meminjam apa, tanggal pinjam & tanggal kembali
  yang dijanjikan; pengembalian dengan kondisi saat kembali; aturan status
  otomatis (stok habis → Dipinjam; kembali rusak berat → Rusak)
- **Terlambat:** peminjaman yang melewati tanggal kembali ditandai Terlambat
  di dashboard dan daftar peminjaman
- **Dashboard:** total aset, total nilai aset (Σ harga beli × jumlah), jumlah
  per status, peringatan stok menipis (jumlah ≤ 2), peminjaman terlambat,
  peminjaman & aset terbaru
- **Cari & filter:** kata kunci (nama/kode/serial/merek), kategori, status,
  kondisi, lokasi; pagination
- **Export:** daftar aset ke Excel (.xlsx, maatwebsite/excel) dan CSV,
  menghormati filter yang aktif; hanya Admin/Staff
- **Riwayat aset:** setiap pembuatan, perubahan, peminjaman, pengembalian,
  dan perawatan tercatat (siapa, kapan, dari apa ke apa)
- **Kelola pengguna:** Admin bisa mengubah peran pengguna

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3 |
| Database | MySQL (SQLite untuk demo lokal) |
| Frontend | Blade + Tailwind CSS (Laravel Breeze) |
| Auth | Laravel Breeze (login, register, profil) |
| Export | maatwebsite/excel 4 (PhpSpreadsheet) + CSV bawaan |

## Cara Menjalankan di Lokal

### Syarat

- PHP 8.2+ (dengan ekstensi `mbstring`, `xml`, `curl`, `zip`, `gd`,
  `sqlite3`/`mysql`) — `gd` dibutuhkan oleh export Excel (PhpSpreadsheet)
- Composer 2
- MySQL 8 (opsional — SQLite sudah cukup untuk demo) dan Node.js 18+ (untuk build aset)

### Langkah

```bash
# 1. Clone repo ini
git clone https://github.com/ralphiadam222/inventory-asset-system.git
cd inventory-asset-system

# 2. Install dependency PHP dan JavaScript
composer install
npm install && npm run build

# 3. Salin konfigurasi dan buat app key
cp .env.example .env
php artisan key:generate

# 4a. Database — opsi A: SQLite (paling mudah, tanpa MySQL)
touch database/database.sqlite
# pastikan .env: DB_CONNECTION=sqlite

# 4b. Database — opsi B: MySQL
# Buat database kosong bernama inventory, lalu isi .env:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=inventory
# DB_USERNAME=root
# DB_PASSWORD=...

# 5. Migrasi + data demo
php artisan migrate --seed

# 6. Jalankan
php artisan serve
# Buka http://127.0.0.1:8000
```

### Akun demo (password semua: `demo123`)

| Peran | Email |
|---|---|
| Admin | `admin@demo.local` |
| Staff | `staff@demo.local` |
| User | `user@demo.local` |

> ⚠️ Akun demo hanya untuk mencoba di lokal. Jangan dipakai di server publik;
> hapus lewat seeder / ganti password sebelum deploy.

Data demo yang ikut ter-seed: 6 kategori, 14 aset contoh (total nilai
Rp 131.050.000), 6 peminjaman (termasuk 1 yang sudah terlambat dan 1 aset
dalam perawatan), dan 21 baris riwayat aset.

## Struktur Folder

```
app/
  Exports/AssetsExport.php       # Export .xlsx (maatwebsite/excel) + query CSV
  Http/Controllers/
    DashboardController.php      # Statistik dashboard
    AssetController.php          # CRUD aset + export
    LoanController.php           # Peminjaman & pengembalian
    Admin/UserController.php     # Kelola peran pengguna (admin)
  Http/Middleware/EnsureRole.php # Cek peran user / staff / admin
  Models/
    Asset.php  Category.php  Loan.php  AssetHistory.php
    User.php (role + relasi)
  Policies/AssetPolicy.php  LoanPolicy.php
database/
  migrations/                    # users (+role), categories, assets,
                                 # loans, asset_histories
  seeders/                       # CategorySeeder, UserSeeder,
                                 # AssetSeeder, LoanSeeder
routes/web.php                   # Semua route aset, peminjaman & admin
resources/views/
  dashboard.blade.php            # Statistik + stok menipis + terlambat
  assets/                        # index (cari/filter), create, edit, show
  loans/                         # index, create, show (+form pengembalian)
  admin/users/index.blade.php    # Daftar pengguna & ubah peran
tests/Feature/InventoryTest.php  # 15 test inventaris
PLAN.md                          # Rancangan lengkap + rencana v2
```

## Screenshot

Belum ada screenshot di repo ini. Cara mengambilnya setelah aplikasi jalan:

1. Jalankan `php artisan serve`, login sebagai `admin@demo.local`.
2. Ambil screenshot dashboard (`/dashboard`), daftar aset (`/assets`),
   dan detail aset (`/assets/1`).
3. Simpan sebagai `docs/screenshots/dashboard.png`,
   `docs/screenshots/assets.png`, dan `docs/screenshots/asset-detail.png`,
   lalu tautkan di sini.

## Yang Belum Ada (TODO / v2)

- Perawatan terjadwal + pengingat
- Barcode / QR code per aset
- Notifikasi email saat peminjaman mendekati jatuh tempo
- Upload foto aset
- Laporan bulanan & grafik nilai aset
- Depresiasi / penyusutan nilai aset
- API sederhana untuk cek stok

Lihat `PLAN.md` untuk rancangan lengkap dan daftar TODO.

## Lisensi

MIT — bebas dipakai untuk belajar dan portofolio.
