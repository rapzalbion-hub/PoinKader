# ROADMAP PEMBANGUNAN — POIN KADER

**Nama Aplikasi:** POIN KADER  
**Nama Lengkap:** Sistem Apresiasi dan Monitoring Aktivitas Kader IPNU & IPPNU Desa Nglarangan  
**Tagline:** *"Mencatat Aktivitas, Mengapresiasi Kontribusi, Membangun Kader yang Aktif."*

---

## Ringkasan Progres Fase

| Fase | Nama Fase | Status | Catatan |
|---|---|---|---|
| Fase 1 | Analisis dan Persiapan | ✅ Selesai | Workspace diperiksa, Laravel 13.45.0 terpasang, Git diinisialisasi, dokumentasi arsitektur & ERD selesai |
| Fase 2 | Database dan Autentikasi | ✅ Selesai | PostgreSQL Laragon aktif, 14 tabel + index/partial unique, 14 model, seeder awal, login username/email, RBAC & 14/14 test lulus |
| Fase 3 | UI/UX dan Layout | ✅ Selesai | Tema Emerald Green, Vite + Bootstrap 5 + Icons + Chart.js, Landing Page, Login, Layout Dashboard responsif & komponen Blade |
| Fase 4 | Manajemen Pengguna | ✅ Selesai | Dashboard 3 role data aktual + Chart.js, CRUD Anggota & Pengurus sesuai RBAC, Profil, 19/19 test lulus |
| Fase 5 | Manajemen Kegiatan | ✅ Selesai | CRUD Kategori & Kegiatan, poster, target IPNU/IPPNU/Gabungan, arsip aman, notifikasi kegiatan, 23/23 test lulus |
| Fase 6 | QR Code dan Presensi | ✅ Selesai | Sesi QR hash + expiry + kode manual, scanner HP, verifikasi Pending/Approved/Rejected, idempotent, 29/29 test lulus |
| Fase 7 | Poin dan Leaderboard | ✅ Selesai | Aturan poin, ledger & koreksi poin, periode 2 tahun, leaderboard bulanan & periode + tie-breaker, 33/33 test lulus |
| Fase 8 | Badge dan Notifikasi | ✅ Selesai | CRUD badge, awarding otomatis/manual, Badge Saya, notifikasi terisolasi anti-IDOR, 36/36 test lulus |
| Fase 9 | Laporan dan Audit Log | ✅ Selesai | 6 jenis laporan terfilter, ekspor PDF (DomPDF) & Excel `.xlsx` (OpenSpout), Audit Log immutable, Pengaturan Aplikasi, 39/39 test lulus |
| Fase 10 | Testing dan Finalisasi | ✅ Selesai | 100 rute terverifikasi, semua Blade view terkompilasi, smoke test HTTP 200, dokumentasi & 39/39 PHPUnit test lulus di PostgreSQL |

---

## Rincian Tahapan Implementasi

### FASE 1 — Analisis dan Persiapan
- [x] Periksa isi workspace `C:\PROJECT\PoinKader`
- [x] Verifikasi lingkungan: PHP 8.3.31 (`pdo_pgsql`, `pgsql`, `gd`, `zip`), Composer 2.9.8, Node.js v24.21.0, NPM 11.19.0, Git 2.37.3, PostgreSQL 14.5 (Laragon)
- [x] Inisialisasi proyek Laravel 13.45.0 dan repositori Git
- [x] Buat `ROADMAP.md`
- [x] Buat `docs/architecture.md`
- [x] Buat `docs/database-erd.md`
- [x] Buat `docs/role-access.md`
- [x] Buat `docs/features.md`
- [x] Buat `docs/deployment.md`
- [x] Buat `README.md`

### FASE 2 — Database dan Autentikasi
- [x] Konfigurasi koneksi PostgreSQL pada `.env`, `.env.example`, dan `phpunit.xml`
- [x] Buat seluruh migration PostgreSQL (14 tabel utama + foreign key, unique constraint, partial unique index, index)
- [x] Buat seluruh Model Eloquent beserta relasi dan cast
- [x] Buat Seeder awal: Admin Utama, Periode Kepengurusan aktif, Kategori Kegiatan, Aturan Poin awal, Badge awal, Pengaturan Aplikasi
- [x] Implementasi Autentikasi (Login username/email, Logout, Ubah Password, tanpa registrasi publik)
- [x] Implementasi Middleware RBAC (`EnsureUserHasRole`, `EnsureUserIsActive`) dan Laravel Policies/Gates
- [x] Pengujian autentikasi dan otorisasi dasar menggunakan Laravel Testing (14/14 lulus)

### FASE 3 — UI/UX dan Layout
- [x] Konfigurasi Vite dengan Bootstrap 5, Bootstrap Icons, Chart.js, font Inter, dan tema Emerald Green + Off-White + Dark Slate
- [x] Buat Landing Page POIN KADER (IPNU & IPPNU Desa Nglarangan, placeholder logo mudah diganti, ilustrasi kader, penjelasan poin & QR)
- [x] Buat halaman Login responsif
- [x] Buat layout Dashboard terpadu dengan Sidebar Emerald (drawer di mobile) dan Navbar
- [x] Buat komponen Blade reusable: stat card, badge status, tabel responsif, modal konfirmasi, alert/toast, notifikasi dropdown

### FASE 4 — Manajemen Pengguna
- [x] Dashboard Admin Utama dengan data aktual database + grafik Chart.js
- [x] Dashboard Pengurus dengan ringkasan operasional aktual
- [x] Dashboard Anggota dengan poin pribadi, peringkat, badge, kegiatan, notifikasi
- [x] Manajemen Anggota (CRUD, detail, nonaktifkan/aktifkan kembali, proteksi hapus jika ada riwayat, pencarian, filter IPNU/IPPNU & status, pagination)
- [x] Manajemen Pengurus (khusus Admin Utama)
- [x] Profil & ubah password untuk semua role

### FASE 5 — Manajemen Kegiatan
- [x] CRUD Kategori Kegiatan (Admin Utama)
- [x] CRUD Kegiatan (Admin Utama & Pengurus) dengan upload poster tervalidasi
- [x] Filter target peserta (`IPNU`, `IPPNU`, `GABUNGAN`) dan status (`draft`, `published`, `ongoing`, `completed`, `cancelled`)
- [x] Prosedur arsip aman untuk kegiatan yang memiliki riwayat presensi/poin
- [x] Daftar & detail kegiatan untuk Anggota (hanya yang dipublikasikan & sesuai organisasinya)

### FASE 6 — QR Code dan Presensi
- [x] Pembuatan sesi presensi QR Code oleh Admin Utama/Pengurus (token acak kriptografis + hash + expiry + kode manual)
- [x] Tampilan QR Code layar penuh & tombol tutup sesi
- [x] Halaman pemindai QR menggunakan kamera HP (`html5-qrcode`) + input kode manual
- [x] Validasi token, status sesi, expiry, target organisasi, dan pencegahan presensi ganda
- [x] Pencatatan presensi status `pending`
- [x] Dashboard verifikasi presensi (Pending, Approved, Rejected) dengan alasan wajib saat menolak
- [x] Integrasi database transaction & idempotency saat persetujuan presensi

### FASE 7 — Poin dan Leaderboard
- [x] CRUD Aturan Poin (khusus Admin Utama)
- [x] Immutable Point Ledger (`EARN`, `ADJUSTMENT`, `REVERSAL`) via `PointService`
- [x] Koreksi poin manual (Admin Utama) dengan alasan wajib & pencatatan aktor
- [x] Leaderboard Bulanan (filter IPNU, IPPNU, Gabungan; tanpa akumulasi bulan sebelumnya; tie-breaker konsisten)
- [x] Manajemen Periode Kepengurusan 2 Tahun (Admin Utama) & Leaderboard Periode
- [x] Riwayat poin pribadi Anggota

### FASE 8 — Badge dan Notifikasi
- [x] CRUD Badge (Admin Utama)
- [x] Pemberian badge otomatis berdasarkan aturan dan manual oleh Admin Utama via `BadgeService`
- [x] Tampilan badge di Dashboard Anggota, Profil, dan Detail Anggota
- [x] Sistem notifikasi in-app untuk kegiatan, presensi, poin, dan badge dengan isolasi per pengguna

### FASE 9 — Laporan dan Audit Log
- [x] Halaman Laporan (Anggota, Kegiatan, Kehadiran, Poin, Leaderboard, Aktivitas Anggota) dengan filter lengkap
- [x] Ekspor Laporan ke PDF (`dompdf/dompdf`) dan Excel `.xlsx` (`openspout/openspout`) khusus Admin Utama
- [x] Pencatatan dan tampilan Audit Log immutable (khusus Admin Utama)
- [x] Pengaturan Aplikasi (khusus Admin Utama)

### FASE 10 — Testing dan Finalisasi
- [x] Jalankan seluruh migration & seeder bersih di PostgreSQL (`poin_kader`)
- [x] Jalankan seluruh automated test suite (39/39 test, 167 assertion lulus di PostgreSQL `poin_kader_test`)
- [x] Pemeriksaan keamanan (CSRF, IDOR, RBAC 100 rute, upload file max 2MB, kredensial `.env`)
- [x] Pemeriksaan responsivitas desktop, tablet, dan mobile (Bootstrap 5 + Offcanvas sidebar drawer + Vite build)
- [x] Finalisasi `README.md` dan `docs/deployment.md` (termasuk panduan Supabase PostgreSQL)
