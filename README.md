# POIN KADER

**Sistem Apresiasi dan Monitoring Aktivitas Kader IPNU & IPPNU Desa Nglarangan**

> *"Mencatat Aktivitas, Mengapresiasi Kontribusi, Membangun Kader yang Aktif."*

POIN KADER adalah aplikasi web terintegrasi untuk mencatat kehadiran kader melalui QR Code terverifikasi, menghitung poin kontribusi berbasis ledger immutable, menampilkan leaderboard bulanan dan periode kepengurusan (2 tahun), memberikan badge apresiasi, serta menyediakan pelaporan organisasi dan ekspor PDF/Excel bagi **IPNU** (Ikatan Pelajar Nahdlatul Ulama) dan **IPPNU** (Ikatan Pelajar Putri Nahdlatul Ulama) Desa Nglarangan.

---

## Teknologi yang Digunakan

- **Backend:** Laravel 13 (PHP 8.3+), Eloquent ORM, Middleware RBAC, Policies & Gates, Form Request Validation, Service Layer (`AttendanceService`, `QRCodeService`, `PointService`, `LeaderboardService`, `BadgeService`, `ReportService`, `NotificationService`, `AuditLogService`, `ActivityService`, `MemberManagementService`)
- **Frontend:** Laravel Blade, HTML5, CSS3, Bootstrap 5, Bootstrap Icons, JavaScript Vanilla, Chart.js, `html5-qrcode`, Vite
- **Ekspor & QR:** `bacon/bacon-qr-code` (SVG QR Code), `dompdf/dompdf` (PDF), `openspout/openspout` (Excel `.xlsx`)
- **Database:** PostgreSQL 14+ (Laragon lokal untuk pengembangan & Supabase PostgreSQL untuk production)
- **Pengujian:** PHPUnit / Laravel Testing (39 test, 167 assertion di PostgreSQL)

---

## Persyaratan Instalasi Lokal

- PHP >= 8.3 dengan ekstensi: `pdo_pgsql`, `pgsql`, `gd`, `zip`, `mbstring`, `openssl`, `fileinfo`, `intl`
- Composer >= 2.x
- Node.js >= 20 & NPM
- PostgreSQL 14+ (disarankan melalui Laragon)

---

## Cara Instalasi & Konfigurasi Lokal

```bash
# 1. Install dependensi PHP dan frontend
composer install
npm install

# 2. Salin konfigurasi environment
cp .env.example .env

# 3. Generate application key
php artisan key:generate

# 4. Build asset frontend (Vite)
npm run build

# 5. Buat symlink storage publik (poster kegiatan & foto profil)
php artisan storage:link
```

### Konfigurasi Database PostgreSQL (Laragon)

1. Aktifkan layanan **PostgreSQL** di Laragon (`127.0.0.1:5432`).
2. Buat dua database: `poin_kader` (aplikasi) dan `poin_kader_test` (pengujian PHPUnit).
3. Sesuaikan koneksi di `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=poin_kader
DB_USERNAME=postgres
DB_PASSWORD=
```

### Menjalankan Migration & Seeder Awal

```bash
php artisan migrate
php artisan db:seed
```

### Akun Admin Utama Pertama

Akun Admin Utama dibuat secara aman melalui `InitialSetupSeeder` (tidak ada halaman registrasi publik):
- Anda dapat mengatur `INITIAL_ADMIN_NAME`, `INITIAL_ADMIN_USERNAME`, `INITIAL_ADMIN_EMAIL`, dan `INITIAL_ADMIN_PASSWORD` di `.env` sebelum menjalankan `php artisan db:seed`.
- Pada mode `local`, jika `INITIAL_ADMIN_PASSWORD` belum diisi, seeder membuat akun pengembangan dengan username `admin` (`admin@poinkader.id`) dan password `AdminPoinKader#2026`. **Segera ubah password setelah login pertama.**

ID Anggota: IPNU-2026-0001
Username: bima_pratama
Password Awal: bima9898

- Pada mode `production`, `INITIAL_ADMIN_PASSWORD` wajib disetel melalui environment variable.

### Logo & Banner Resmi IPNU & IPPNU Desa Nglarangan

Aset visual WebP dari `resources/` sudah terpasang pada:
- `public/images/dashboard-utama-poinkader.webp` (Hero Landing Page & Banner Dashboard Utama)
- `public/images/logo-ipnu-ippnu-nglarangan.webp` (Navbar, Login, Sidebar Dashboard, Favicon)
- `public/images/logo-ipnu.webp` & `public/images/logo-ippnu.webp` (Kartu IPNU & IPPNU di Landing Page)
- `public/images/logo-ipnu-ippnu-nglarangan.png` (Kop Laporan PDF untuk kompatibilitas DomPDF)

### Menjalankan Aplikasi Lokal

```bash
# Terminal 1 (jika ingin mode hot-reload frontend)
npm run dev

# Terminal 2 — Server Laravel
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser.

### Menjalankan Pengujian

Pastikan database PostgreSQL `poin_kader_test` tersedia, lalu jalankan:

```bash
php artisan test
```

---

## Dokumentasi Lengkap

- [ROADMAP.md](ROADMAP.md) — Progres lengkap 10 fase pembangunan
- [docs/architecture.md](docs/architecture.md) — Arsitektur aplikasi dan struktur kode
- [docs/database-erd.md](docs/database-erd.md) — Rancangan ERD dan skema 14 tabel PostgreSQL
- [docs/role-access.md](docs/role-access.md) — Matriks role dan aturan hak akses RBAC
- [docs/features.md](docs/features.md) — Daftar fitur per role (Admin Utama, Pengurus, Anggota)
- [docs/deployment.md](docs/deployment.md) — Panduan deployment production & Supabase PostgreSQL
