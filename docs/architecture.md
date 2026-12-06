# Arsitektur Sistem — POIN KADER

Dokumen ini menjelaskan arsitektur teknis aplikasi **POIN KADER — Sistem Apresiasi dan Monitoring Aktivitas Kader IPNU & IPPNU Desa Nglarangan**.

---

## 1. Gambaran Umum Arsitektur

POIN KADER dibangun menggunakan arsitektur **Monolitik Terstruktur (Layered Laravel MVC + Service Layer)** yang mengikuti konvensi standar Laravel tanpa kompleksitas berlebihan.

```mermaid
flowchart TD
    Browser["Browser (Desktop / Tablet / Mobile + Kamera QR)"]
    Middleware["HTTP Middleware (Auth, CSRF, Role RBAC, Active Check)"]
    Controllers["Controllers (Auth / Admin / Pengurus / Anggota)"]
    Requests["Form Request Validation"]
    Policies["Policies & Gates (Otorisasi Data & Anti-IDOR)"]
    Services["Service Layer (Attendance, QRCode, Point, Leaderboard, Badge, Report, Audit, Notification)"]
    Models["Eloquent ORM Models"]
    DB[("PostgreSQL (Lokal Laragon / Supabase Production)")]
    Storage["Local / Public Storage (Poster & Foto Profil)"]

    Browser --> Middleware
    Middleware --> Controllers
    Controllers --> Requests
    Controllers --> Policies
    Controllers --> Services
    Services --> Models
    Models --> DB
    Services --> Storage
```

---

## 2. Stack Teknologi

| Lapisan | Teknologi | Keterangan |
|---|---|---|
| Backend Framework | Laravel 13.45.0 | PHP 8.3.31 |
| ORM & Database Access | Eloquent ORM + PDO `pdo_pgsql` | Transaksi ACID & query terparameterisasi |
| Database | PostgreSQL 14+ | Laragon lokal & Supabase PostgreSQL di production |
| Frontend Templating | Laravel Blade + Blade Components | Bahasa Indonesia penuh |
| UI Framework | Bootstrap 5 + Bootstrap Icons | Tema Emerald Green + Off-White + Dark Slate |
| Interaktivitas & Grafik | JavaScript Vanilla + Chart.js | Tanpa React/Vue/Next.js |
| Asset Bundling | Vite | Kompilasi CSS & JS |
| QR Code | Server-side SVG QR generator + Client-side scanner | Token hash + expiry + kode manual |
| Ekspor Laporan | DomPDF (PDF) & Spreadsheet/Excel Exporter | Filter tanggal, organisasi, kegiatan, periode |
| Testing | PHPUnit (Laravel Testing) | Feature & Unit tests |

---

## 3. Struktur Direktori Aplikasi

```text
app/
├── Enums/
│   ├── ActivityStatus.php          # draft, published, ongoing, completed, cancelled
│   ├── AttendanceStatus.php        # pending, approved, rejected
│   ├── Organization.php            # IPNU, IPPNU
│   ├── PointTransactionType.php    # EARN, ADJUSTMENT, REVERSAL
│   ├── TargetOrganization.php      # IPNU, IPPNU, GABUNGAN
│   └── UserRole.php                # admin_utama, pengurus, anggota
├── Http/
│   ├── Controllers/
│   │   ├── LandingController.php
│   │   ├── Auth/                   # Login, Logout, Password
│   │   ├── Admin/                  # Dashboard, Users/Pengurus, Members, Categories, Activities,
│   │   │                           # QrSessions, Attendances, PointRules, PointTransactions,
│   │   │                           # Periods, Badges, Leaderboard, Reports, AuditLogs, Settings
│   │   ├── Pengurus/               # Dashboard, Members, Activities, QrSessions, Attendances,
│   │   │                           # Points (read-only), Leaderboard, Reports (operasional), Profile
│   │   └── Anggota/                # Dashboard, Activities, ScanQr, Attendances, Points,
│   │                               # Leaderboard, Badges, Notifications, Profile
│   ├── Middleware/
│   │   ├── EnsureUserHasRole.php
│   │   └── EnsureUserIsActive.php
│   └── Requests/                   # Form Request terpisah per fitur
├── Models/                         # 14 Model Eloquent
├── Policies/                       # Policy otorisasi tingkat record (anti-IDOR)
└── Services/
    ├── AttendanceService.php       # Check-in QR/manual, verifikasi transaksi & idempotent
    ├── AuditLogService.php         # Pencatatan audit log immutable
    ├── BadgeService.php            # Evaluasi aturan badge & pemberian badge
    ├── LeaderboardService.php      # Perhitungan leaderboard bulanan & periode 2 tahun
    ├── NotificationService.php     # Pembuatan notifikasi in-app
    ├── PointService.php            # Ledger transaksi poin & koreksi
    ├── QRCodeService.php           # Generate token acak, hash, expiry, & validasi
    └── ReportService.php           # Agregasi laporan & ekspor PDF/Excel

resources/
├── css/
│   └── app.css                     # Design tokens Emerald + Bootstrap customization
├── js/
│   └── app.js                      # Sidebar drawer, modal, toast, Chart.js & QR scanner helper
└── views/
    ├── layouts/                    # guest.blade.php, app.blade.php
    ├── components/                 # stat-card, status-badge, confirm-modal, toast, empty-state, dll.
    ├── landing.blade.php
    ├── auth/
    ├── admin/
    ├── pengurus/
    └── anggota/
```

---

## 4. Prinsip Arsitektur Kunci

### 4.1 Satu Sistem Terintegrasi IPNU & IPPNU
- Organisasi (`IPNU` dan `IPPNU`) adalah atribut pada profil kader (`members.organization`), **bukan** role tambahan.
- Kegiatan memiliki atribut `target_organization` (`IPNU`, `IPPNU`, atau `GABUNGAN`).
- Anggota hanya dapat melihat dan melakukan presensi pada kegiatan yang dipublikasikan dan sesuai dengan organisasinya (`target_organization = GABUNGAN` atau sama dengan `member.organization`).

### 4.2 Pemisahan Autentikasi dan Profil Kader
- Tabel `users` menyimpan kredensial autentikasi (`username`, `email`, `password`, `role`, `is_active`).
- Tabel `members` menyimpan identitas keanggotaan kader (`member_code`, `full_name`, `organization`, `phone`, `address`, `photo_path`, `joined_at`, `status`).
- Pemisahan ini menjaga kebersihan domain dan integritas historis data kader.

### 4.3 Immutable Point Ledger (Anti-Manipulasi & Anti-Poin Ganda)
- Total poin **tidak** disimpan sebagai kolom angka bebas edit di tabel `members`.
- Setiap perolehan poin (`EARN`), penyesuaian (`ADJUSTMENT`), dan pembalikan (`REVERSAL`) dicatat sebagai baris baru di `point_transactions`.
- Persetujuan presensi dijalankan dalam `DB::transaction()` dengan `lockForUpdate()` pada record `attendances` ditambah *partial unique index* di PostgreSQL untuk `(attendance_id) WHERE transaction_type = 'EARN'` agar proses persetujuan benar-benar **idempotent**.

### 4.4 Keamanan Presensi QR Code
- Token QR dihasilkan secara kriptografis (`bin2hex(random_bytes(32))`) dan tidak pernah menggunakan ID database.
- Pencocokan di backend menggunakan `hash('sha256', $token)` terhadap kolom `token_hash`.
- Setiap sesi memiliki `expires_at` dan status (`open`, `closed`, `expired`).
- Pengawasan manusia tetap wajib: scan QR hanya mencatat status `pending`, poin baru masuk setelah verifikasi `approved` oleh Pengurus atau Admin Utama.

### 4.5 Keamanan & Anti-IDOR
- Selalu mengambil identitas pengguna dari `auth()->user()`, tidak pernah mempercayai `user_id` atau `role` dari input frontend.
- Semua rute diproteksi middleware role dan verifikasi kepemilikan record via Policies/Gates.
- Upload file (poster kegiatan & foto profil) dibatasi MIME type (`jpg`, `jpeg`, `png`, `webp`) dan ukuran maksimal (2 MB).
