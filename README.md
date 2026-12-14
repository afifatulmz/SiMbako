<div align="center">
  <img src="Dokum/logo_simbako.png" alt="Logo SiMbako" width="140">
  <h1>SiMbako — Sistem Informasi Manajemen Kemitraan Tembakau Jember</h1>
</div>

**SiMbako** adalah aplikasi web terintegrasi berbasis **Laravel 13** untuk mengelola kemitraan budidaya hingga penerimaan dan *grading* hasil panen tembakau Kabupaten Jember (**Besuki Na-Oogst / BNO**, **Voor-Oogst / Casturi**, dan **Tembakau Bawah Naungan / TBN**) secara transparan dari lahan ke gudang.

---

## Fitur Utama & Alur Bisnis (4 Role)

### 1. Admin Operator (Pusat / Lintas Gudang)
- Mengelola data master global: **Kecamatan** (`Ambulu`, `Wuluhan`, `Kalisat`, `Mayang`), **Gudang Mitra**, **Periode Musim Tanam**, serta manajemen akun **Admin Gudang**.
- Memantau **Dashboard & Laporan Rekapitulasi Lintas Gudang** secara *read-only* tanpa mencampuri transaksi harian atau antrean verifikasi gudang.

### 2. Admin Gudang (Operasional Gudang & Mutu)
- Terisolasi penuh pada `warehouse_id` gudangnya masing-masing.
- Mengelola akun **Petugas Lapangan** di gudangnya, katalog **Varietas Tembakau**, dan **Standar Mutu / Grade** (`wrapper`, `binder`, `filler` untuk Grade `A`, `B`, `C`).
- Memverifikasi pengajuan **Petani Mitra** (baik yang didaftarkan oleh Petugas Lapangan maupun pendaftar mandiri via Google OAuth yang memilih gudangnya) dan pengajuan **Lahan Tembakau** (beserta penentuan tanggal tanam).
- Menghasilkan **Kalender Tanam Otomatis (7 tahapan)** dari pembibitan hingga estimasi petik daun kaki, tengah, dan pucuk melalui `PlantingScheduleGenerator`.
- Mencatat transaksi **Setoran Panen** dengan nomor nota unik otomatis (`NT-YYYYMM-XXXX`), serta melakukan **Inspeksi & Grading Mutu Multi-Item** (kondisi `basah` / `kering`, kadar air, keutuhan daun, warna, foto sampel) lengkap dengan helper **Rekomendasi Grade Otomatis** (`GradeRecommendationService`).
- Mencetak **Nota Rekap Panen (PDF)** dan mengekspor **Laporan Rekapitulasi Pasokan (Excel)**.

### 3. Petugas Lapangan (Kebun / Wilayah Binaan)
- Terisolasi pada `warehouse_id` gudang dan `district_id` kecamatan binaannya.
- Mendaftarkan profil **Petani Mitra** (tanpa mewajibkan petani memiliki akun login terlebih dahulu) dan mengajukan data **Lahan Tembakau** baru.
- Memetakan lokasi dan poligon batas lahan secara interaktif menggunakan **LeafletJS + OpenStreetMap** (dengan tombol *Ambil Koordinat GPS Saat Ini* serta unggah foto fisik lahan maks. 5 MB).
- Memperbarui tanggal realisasi tahapan budidaya pada **Kalender & Tahapan Budidaya**.

### 4. Petani Mitra (Portal Transparansi)
- Login menggunakan **Google OAuth 2.0**:
  - **Sudah terdaftar oleh Petugas Lapangan:** Jika email Google cocok dengan data di tabel `farmers` yang sudah memiliki `warehouse_id`, akun `users` dan profil `farmers` langsung tertaut otomatis untuk mengakses Portal Petani tanpa mengisi form ulang.
  - **Pendaftar mandiri baru:** Jika email belum terdaftar di gudang mana pun, petani diarahkan ke halaman **Lengkapi Profil & Pilih Gudang Mitra** (memilih Gudang Mitra tujuan, Kecamatan, NIK 16 digit, No. HP, dan Alamat), kemudian masuk antrean verifikasi **Admin Gudang** tujuan sebelum dapat mengakses dashboard utama.
- Memantau status verifikasi lahan, kalender jadwal tanam, riwayat setoran panen beserta rincian grade, serta mengunduh **Nota Rekap Panen (PDF)**.

---

## Cuplikan Antarmuka Aplikasi

| Halaman Login & OAuth | Pemetaan Lahan (LeafletJS) |
| :---: | :---: |
| ![Halaman Login](Dokum/Login.png) | ![Peta Lahan](Dokum/Peta.png) |

---

## Arsitektur & Keamanan Sistem

- **Framework & Stack:** Laravel 13 (`^13.17`), PHP `^8.3`, MySQL, Tailwind CSS v4 (`^4.0`), Vite 8.
- **Autentikasi & OAuth:** `laravel/socialite` (`^5.33`) untuk Google OAuth 2.0 dengan **PKCE** dan validasi `state` (`openid`, `email`, `profile`), dilengkapi pengecekan kredensial agar tidak memicu crash `invalid_client`.
- **Dokumen & Pelaporan:** `barryvdh/laravel-dompdf` (`^3.1`) untuk Nota Rekap Panen PDF dan `maatwebsite/excel` (`^4.0`) melalui `SupplyRecapExport` untuk ekspor Excel.
- **Isolasi Data Multi-Gudang:** Global Scope `WarehouseScope` & trait `BelongsToWarehouse`, dikombinasikan dengan middleware `CheckRole`, `EnsureUserIsActive`, dan Laravel Policy (`FarmerPolicy`, `FieldPolicy`, `HarvestPolicy`, `InspectionPolicy`, `PlantingSchedulePolicy`, `UserPolicy`, dll.).
- **Soft Deletes & Proteksi Histori:** Seluruh entitas master dan transaksi mendukung `SoftDeletes` (`deleted_at`), dengan relasi histori menggunakan `->withTrashed()` agar laporan, PDF, dan Excel lama tetap terbaca utuh tanpa error, serta pemblokiran penghapusan lahan yang sudah memiliki catatan panen.
- **Privasi & Integritas Data:** Kolom `nik` petani dienkripsi di level model (`'nik' => 'encrypted'`) dan ditampilkan tersamar via accessor `maskedNik` (contoh: `350901******0004`), sementara pembuatan nomor nota (`Harvest::generateNoteNumber`) dan kode petani (`Farmer::generateCode`) menggunakan `lockForUpdate()`.
- **Jejak Audit Status:** Setiap perubahan status verifikasi petani, lahan, dan akun pengguna dicatat ke tabel `status_logs` polimorfik (`StatusLog`).

---

## Struktur Direktori Utama

```text
app/
├── Exports/SupplyRecapExport.php          # Ekspor Excel rekapitulasi pasokan per kecamatan & musim
├── Http/
│   ├── Controllers/
│   │   ├── Auth/GoogleAuthController.php  # OAuth Google PKCE, Lengkapi Profil Petani, Pending Approval, Demo Login
│   │   ├── DashboardController.php        # KPI & ringkasan pasokan per peran
│   │   ├── FarmerController.php           # CRUD & verifikasi petani per gudang
│   │   ├── FieldController.php            # Pemetaan lahan LeafletJS, verifikasi & kunci hapus ber-panen
│   │   ├── HarvestController.php          # Pencatatan setoran panen & nomor nota otomatis
│   │   ├── InspectionController.php       # Grading multi-item & rekomendasi grade
│   │   ├── PlantingScheduleController.php # Kalender budidaya & realisasi lapangan
│   │   ├── ReportController.php           # Nota Panen PDF & ekspor Excel
│   │   └── UserController.php             # Manajemen akun Admin Gudang & Petugas Lapangan
│   ├── Middleware/
│   │   ├── CheckRole.php                  # Pembatasan akses rute berbasis peran
│   │   └── EnsureUserIsActive.php         # Blokir akun belum aktif / belum melengkapi profil gudang
├── Models/
│   ├── Concerns/BelongsToWarehouse.php    # Trait isolasi gudang otomatis
│   └── Scopes/WarehouseScope.php          # Global scope filter warehouse_id
├── Policies/                              # Otorisasi granular per model & peran
└── Services/
    ├── GradeRecommendationService.php     # Kalkulasi rekomendasi grade A/B/C dari Standar Mutu gudang
    └── PlantingScheduleGenerator.php      # Generator 7 tahapan jadwal tanam otomatis
```

---

## Prasyarat Perangkat Lunak & Lingkungan Pengembangan
Sebelum menjalankan langkah instalasi, pastikan perangkat telah terpasang komponen berikut:

- **PHP (`^8.3`):** Wajib mengaktifkan ekstensi standar Laravel serta ekstensi pendukung pemrosesan PDF dan Excel, meliputi `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, dan `zip`.
- **Composer (`2.8.12`):** Digunakan untuk menginstal dan mengelola paket dependensi *backend* Laravel 13.
- **Node.js (`v24.21.0` atau `22.x` LTS) & NPM:** Digunakan untuk kompilasi aset *frontend* (Tailwind CSS v4 dan Vite 8).
- **Basis Data:** MySQL `8.0+` atau MariaDB `10.6+` (atau SQLite `3.35+` untuk pengujian cepat).
- **Lingkungan Server Lokal & Git:** Laragon (direkomendasikan di Windows), XAMPP, atau *built-in server* Artisan (`php artisan serve`), serta Git untuk mengunduh repositori.

## Panduan Instalasi Lokal

1. **Clone repository & masuk ke direktori proyek:**
   ```bash
   git clone <url-repository> SiMbako
   cd SiMbako
   ```

2. **Instal dependensi PHP & JavaScript:**
   ```bash
   composer install
   npm install
   ```

3. **Salin konfigurasi environment & buat application key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi Database & Google OAuth di `.env`:**
   Sesuaikan koneksi MySQL (atau SQLite bila diinginkan) dan kredensial Google Cloud OAuth 2.0:
   ```env
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=simbako
   DB_USERNAME=root
   DB_PASSWORD=

   GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=your-client-secret
   GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
   ```

5. **Jalankan migrasi & seeder awal:**
   ```bash
   php artisan migrate --seed
   ```

6. **Buat symlink penyimpanan publik (untuk foto lahan & sampel daun):**
   ```bash
   php artisan storage:link
   ```

7. **Build aset Tailwind CSS v4 & jalankan server pengembangan:**
   ```bash
   npm run build
   php artisan serve
   ```
   Akses aplikasi melalui `http://127.0.0.1:8000`.

---

## Akun Demo (Hasil `DatabaseSeeder`)

Semua akun di bawah ini dibuat oleh `database/seeders/DatabaseSeeder.php` dengan kata sandi default `password`. Pada `APP_ENV=local`, halaman `/login` juga menyediakan panel **Login Pengujian Lokal** untuk masuk cepat ke masing-masing peran:

| Peran (`role`) | Email | Password | Keterangan |
| :--- | :--- | :--- | :--- |
| `admin_operator` | `operator@simbako.id` | `password` | Admin Operator Pusat (lintas gudang) |
| `admin_gudang` | `gudang@simbako.id` | `password` | Admin Gudang Mitra Ambulu (`GDG-JBR-01`) |
| `petugas_lapangan` | `petugas@simbako.id` | `password` | Petugas Lapangan Kec. Ambulu (`PL-JBR-001`) |
| `petani` | `petani@simbako.id` | `password` | Petani Mitra tertaut akun (`Slamet Riyadi`) |

> `DatabaseSeeder` juga menyediakan profil petani pra-registrasi belum tertaut akun login (`petani.baru@gmail.com`) untuk menguji penautan otomatis saat login Google OAuth.

---

## Pengujian Otomatis

Jalankan seluruh *unit & feature test* menggunakan perintah berikut:

```bash
php artisan test
```

Cakupan *Feature Test* di `tests/Feature/`:
- `GoogleOAuthLinkingTest` — Validasi kredensial OAuth, *auto-link* petani pra-registrasi, form **Lengkapi Profil & Pilih Gudang Mitra** bagi pendaftar mandiri, isolasi antrean verifikasi ke Admin Gudang terkait, serta pencegahan *double-approval*.
- `WarehouseIsolationTest` — Isolasi data lintas gudang (`WarehouseScope`), wilayah binaan kecamatan Petugas Lapangan, dan portal *read-only* Petani.
- `RoleAccessAndSubmissionWorkflowTest` — Pemisahan hak akses pengajuan vs verifikasi, pemblokiran lahan belum disetujui pada panen/jadwal, kontrol tombol per status & peran, serta pemblokiran hapus lahan yang sudah memiliki panen.
- `UserManagementRestrictionsTest` — Pembatasan manajemen akun untuk `admin_operator` dan `admin_gudang`, proteksi terhadap penonaktifan/penghapusan akun sendiri, serta pelestarian relasi histori pasca *soft delete*.
- `PlantingScheduleGeneratorTest` — Pembuatan 7 tahapan jadwal tanam otomatis dan pelestarian realisasi lapangan saat regenerasi jadwal.
- `HarvestInspectionReportTest` — Pencatatan panen, rekomendasi grade otomatis, inspeksi multi-item, ekspor PDF, dan ekspor Excel.
- `SoftDeletesSafetyTest` — Keamanan histori, dashboard, PDF, dan Excel setelah entitas master diarsipkan (*soft delete*).
- `SidebarAndOperatorDashboardTest` — Konsistensi menu sidebar RBAC, tab master Admin Operator, dan KPI dashboard.
