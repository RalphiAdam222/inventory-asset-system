# PLAN — Inventory & Asset Management System

**Pemilik:** Ralphi Adam Subekti (S1 Informatika, Universitas Telkom, lulus 2025)
**GitHub:** ralphiadam222
**Dibuat:** 6 Desember 2026
**Teknologi:** Laravel 13 (PHP 8.3), MySQL (SQLite untuk demo lokal), Blade + Tailwind CSS (via Laravel Breeze), maatwebsite/excel untuk export .xlsx
**Status:** Kode awal v1 — aplikasi jalan secara lokal, belum di-deploy.

## 1. Tujuan

Aplikasi inventaris internal untuk kantor / sekolah / tim kecil: mencatat aset
(laptop, monitor, printer, perangkat jaringan, furniture), memantau kondisi dan
stoknya, mencatat siapa meminjam apa dan kapan harus kembali, serta mengekspor
daftar aset ke Excel/CSV untuk laporan.

Proyek ini dibuat sebagai portofolio untuk lamaran **Admin dan IT Support** —
persis pekerjaan yang dilamar Ralphi — dan menunjukkan keterampilan yang relevan:
manajemen aset dan inventaris, pencatatan peminjaman, alur status, dan laporan.

Bukan proyek kuliah yang diunggah apa adanya: ini sistem yang dirancang end-to-end
dengan peran, alur peminjaman, riwayat aktivitas, dan data demo yang realistis.

## 2. Pengguna & peran

| Peran | Siapa | Bisa apa |
|---|---|---|
| **User** | Karyawan / staf | Lihat daftar & detail aset, lihat peminjaman sendiri, lihat dashboard |
| **Staff** | Staf inventaris / IT | Semua yang bisa User, plus: tambah & ubah aset, catat peminjaman & pengembalian, export Excel/CSV |
| **Admin** | Koordinator / atasan | Semua yang bisa Staff, plus: hapus aset (ditandai `dihapus`), kelola pengguna (ubah peran) |

Peran disimpan di kolom `users.role` (`user` / `staff` / `admin`), dicek oleh
middleware `EnsureRole` dan oleh `AssetPolicy` / `LoanPolicy`.

## 3. Fitur v1 (sudah dibuat)

- [x] Login / register / logout dan profil (Laravel Breeze, Blade)
- [x] CRUD aset: nama, kategori, merek, model, nomor serial (unik), lokasi,
      tanggal beli, harga beli, kondisi, status, jumlah/stok, ditugaskan ke
- [x] Kode aset otomatis: `AST-0001`, `AST-0002`, …
- [x] Kategori: Laptop, Monitor, Printer, Network, Furniture, Other
- [x] Kondisi: Baik, Rusak Ringan, Rusak Berat, Perlu Perawatan
- [x] Status aset: Tersedia, Dipinjam, Perawatan, Rusak, Dihapus
- [x] Peminjaman: pilih aset & peminjam, tanggal pinjam, tanggal kembali yang
      dijanjikan, catatan; pengembalian dengan tanggal kembali, kondisi saat
      kembali, dan catatan pengembalian
- [x] Aturan status otomatis:
  - Membuat peminjaman: jika unit terakhir yang tersedia ikut dipinjam,
    status aset menjadi Dipinjam; meminjam aset yang stoknya habis ditolak.
  - Mengembalikan: kondisi Baik/Rusak Ringan → Tersedia (jika masih ada stok);
    Rusak Berat → Rusak; Perlu Perawatan → Perawatan.
- [x] Peminjaman terlambat ditandai: masih Dipinjam dan sudah melewati tanggal
      kembali yang dijanjikan (`Loan::isOverdue()`), tampil di dashboard
- [x] Dashboard: total aset, total nilai aset (Σ harga beli × jumlah), jumlah
      per status, peringatan stok menipis (jumlah ≤ 2), peminjaman terlambat,
      peminjaman terbaru, aset terbaru
- [x] Cari & filter aset: kata kunci (nama/kode/serial/merek), kategori,
      status, kondisi, lokasi; pagination 15 per halaman
- [x] Export daftar aset ke Excel (.xlsx, via maatwebsite/excel) dan CSV,
      menghormati filter yang sedang aktif; hanya Admin/Staff
- [x] Riwayat aset (`asset_histories`): dibuat, diubah, dipinjam,
      dikembalikan, perawatan — dicatat siapa, kapan, dari apa ke apa
- [x] Kelola pengguna (admin): lihat pengguna, ubah peran
- [x] Seeder data demo: 3 akun demo + 6 kategori + 14 aset + 6 peminjaman
      (termasuk 1 peminjaman terlambat dan 1 aset dalam perawatan)
- [x] Uji otomatis (Feature test): 15 test inventaris + test bawaan Breeze

## 4. ERD / tabel database

```
users
  id, name, email (unique), password, role (user|staff|admin, default user),
  email_verified_at, remember_token, timestamps

categories
  id, name (unique), slug (unique), description (nullable), is_active (bool),
  timestamps

assets
  id, asset_code (unique, mis. AST-0001), category_id -> categories,
  name, brand (nullable), model (nullable), serial_number (unique, nullable),
  location (nullable), purchase_date (nullable), purchase_price (decimal),
  condition (baik|rusak_ringan|rusak_berat|perlu_perawatan, default baik),
  status (tersedia|dipinjam|perawatan|rusak|dihapus, default tersedia),
  quantity (int, default 1), assigned_to -> users (nullable),
  timestamps
  index: (status), (condition), (location), (category_id)

loans
  id, asset_id -> assets (cascade delete), borrower_id -> users,
  approved_by -> users (nullable), loan_date, expected_return_date,
  actual_return_date (nullable), condition_on_return (nullable),
  status (dipinjam|dikembalikan|terlambat, default dipinjam),
  notes (nullable), return_notes (nullable), timestamps
  index: (status), (expected_return_date)

asset_histories
  id, asset_id -> assets (cascade delete), user_id -> users (nullable),
  action (created|updated|borrowed|returned|maintenance),
  old_value (nullable), new_value (nullable), note (nullable), timestamps
  index: (asset_id)
```

Relasi Eloquent:
- `User` hasMany `assignedAssets` (sebagai penerima tugas), hasMany `loans`
  (sebagai peminjam)
- `Asset` belongsTo `category`, `assignee`; hasMany `loans`, `activeLoans`,
  `histories`
- `Loan` belongsTo `asset`, `borrower`, `approver`
- `Category` hasMany `assets`
- `AssetHistory` belongsTo `asset`, `user`

## 5. Alur peminjaman

```
Staff/Admin mencatat peminjaman (aset tersedia, peminjam, tanggal kembali)
  → aset: status Dipinjam jika stok habis (history: borrowed)
  → peminjam memakai aset
  → Staff/Admin memproses pengembalian: tanggal kembali + kondisi
     - kondisi Baik / Rusak Ringan → aset kembali Tersedia (history: returned)
     - kondisi Rusak Berat → aset Rusak
     - kondisi Perlu Perawatan → aset Perawatan
  → jika tanggal kembali terlewat dan belum dikembalikan: ditandai Terlambat
```

Aturan validasi:
- Aset: nama & kategori wajib; serial unik jika diisi; jumlah min. 1;
  harga beli min. 0.
- Peminjaman: aset & peminjam wajib ada; tanggal kembali ≥ tanggal pinjam;
  aset harus tersedia (stok > 0) — jika tidak, form ditolak dengan pesan.
- Pengembalian: tanggal kembali ≥ tanggal pinjam; kondisi saat kembali wajib.
- Hapus aset hanya Admin; hapus di sini berarti status menjadi `dihapus`
  (data tetap tersimpan untuk audit), bukan hapus baris dari database.

## 6. Route utama

Semua route di bawah `auth` middleware (kecuali halaman depan `/`).

| Method | URI | Controller / aksi | Peran |
|---|---|---|---|
| GET | `/` | Halaman sambutan | publik |
| GET | `/dashboard` | `DashboardController@index` | semua login |
| GET | `/assets` | `AssetController@index` (cari & filter) | semua login |
| GET | `/assets/export?format=xlsx\|csv` | `AssetController@export` | admin, staff |
| GET | `/assets/create` | `AssetController@create` | admin, staff |
| POST | `/assets` | `AssetController@store` | admin, staff |
| GET | `/assets/{asset}` | `AssetController@show` | semua login |
| GET | `/assets/{asset}/edit` | `AssetController@edit` | admin, staff |
| PUT/PATCH | `/assets/{asset}` | `AssetController@update` | admin, staff |
| DELETE | `/assets/{asset}` | `AssetController@destroy` | admin |
| GET | `/loans` | `LoanController@index` | semua login (User hanya miliknya) |
| GET | `/loans/create` | `LoanController@create` | admin, staff |
| POST | `/loans` | `LoanController@store` | admin, staff |
| GET | `/loans/{loan}` | `LoanController@show` | pemilik / staff / admin |
| POST | `/loans/{loan}/return` | `LoanController@returnLoan` | admin, staff |
| GET | `/admin/users` | `Admin\UserController@index` | admin |
| PATCH | `/admin/users/{user}/role` | `Admin\UserController@updateRole` | admin |
| — | `/profile`, `/login`, `/register`, dll. | Breeze | semua login |

Kebijakan akses detail ada di `app/Policies/AssetPolicy.php` dan
`app/Policies/LoanPolicy.php`.

## 7. Rencana v2 (belum dibuat — TODO)

- [ ] Perawatan terjadwal: jadwal perawatan berkala per aset + pengingat
- [ ] Barcode / QR code per aset untuk scan saat pinjam-kembali
- [ ] Notifikasi email saat peminjaman mendekati jatuh tempo
- [ ] Upload foto aset dan lampiran bukti pengembalian
- [ ] Laporan bulanan: aset rusak, peminjaman per kategori, grafik nilai aset
- [ ] Depresiasi / penyusutan nilai aset per tahun
- [ ] API sederhana (REST) untuk cek stok dari aplikasi lain
- [ ] Audit trail yang lebih rinci (siapa mengubah field apa, nilai lama/baru)

## 8. Cara menjalankan

Lihat `README.md` bagian "Cara Menjalankan di Lokal". Intinya:
`composer install`, salin `.env.example` ke `.env`, atur database
(MySQL atau SQLite), `php artisan migrate --seed`, lalu `php artisan serve`.

## 9. Catatan kejujuran

- Akun demo (`demo123`) hanya untuk demo lokal. **Ganti password dan hapus
  akun demo sebelum deploy ke server publik.**
- Belum di-deploy ke mana pun; semua screenshot di README diambil dari
  jalannya aplikasi secara lokal.
- Proyek ini dibuat 6 Des 2026 sebagai kode awal v1; fitur v2 di atas
  memang belum ada dan dicantumkan sebagai TODO, bukan diklaim sudah jadi.
- Proyek portofolio: **bukan pengalaman kerja di perusahaan mana pun.**
  Ralphi tidak pernah bekerja sebagai staf inventaris di perusahaan;
  aplikasi ini adalah proyek praktik yang ia bangun untuk menunjukkan
  keterampilannya.

## 10. Catatan teknis (pelajaran saat membangun)

- `DatabaseSeeder` bawaan Laravel memakai trait `WithoutModelEvents`, yang
  mematikan semua model event saat seeding — termasuk hook `creating` di
  `Asset` yang membuat kode aset otomatis. Karena itu `AssetSeeder`
  mengisi `asset_code` secara eksplisit (`AST-0001` … `AST-0014`).
  Di pemakaian normal (form / tinker / test) hook itu tetap jalan.
- `database/*.sqlite` sengaja ditambahkan ke `.gitignore` supaya file
  database demo (berisi hash password akun demo) tidak ikut ter-commit.
- Export Excel memakai `maatwebsite/excel` v4 + PhpSpreadsheet, yang butuh
  ekstensi PHP `gd`. Di VM ini `gd` sempat belum terpasang dan instalasi
  sempat gagal; setelah `php8.3-gd` dipasang, instalasi berhasil. Di server
  lain pastikan `php-gd` terpasang, atau pakai export CSV yang tidak butuh
  ekstensi tambahan.
- Stok dihitung sederhana: `availableQuantity() = quantity − jumlah
  peminjaman aktif`. Status aset hanya berubah otomatis saat peminjaman
  dibuat (stok habis → Dipinjam) dan saat dikembalikan; tidak ada tabel
  stok terpisah di v1.
