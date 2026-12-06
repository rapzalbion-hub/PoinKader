# Panduan Deployment — POIN KADER

Panduan ini menyiapkan aplikasi **POIN KADER** agar siap dideploy ke lingkungan production menggunakan **Supabase PostgreSQL**.

---

## 1. Persyaratan Server Production

- PHP >= 8.3 dengan ekstensi: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`, `zip`, `intl`
- Composer 2.x
- Node.js >= 20 & NPM (untuk build asset Vite)
- Database PostgreSQL 14+ / **Supabase PostgreSQL**
- **HTTPS wajib aktif** agar browser mobile mengizinkan akses kamera (`navigator.mediaDevices.getUserMedia`) untuk pemindai QR Code (`html5-qrcode`)

---

## 2. Konfigurasi `.env` untuk Supabase PostgreSQL

Jangan pernah menyimpan kredensial asli di repository Git. Isi langsung pada file `.env` atau Environment Variables platform hosting Anda:

```env
APP_NAME="POIN KADER"
APP_ENV=production
APP_KEY=base64:ISI_HASIL_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://poinkader-nglarangan.id
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=pgsql
DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.PROJECT_REF
DB_PASSWORD=PASSWORD_SUPABASE_ANDA
DB_SSLMODE=require

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync

# Hanya diperlukan saat menjalankan seeder instalasi pertama:
INITIAL_ADMIN_NAME="Admin Utama POIN KADER"
INITIAL_ADMIN_USERNAME=admin_nglarangan
INITIAL_ADMIN_EMAIL=admin@poinkader.id
INITIAL_ADMIN_PASSWORD="PASSWORD_KUAT_MIN_12_KARAKTER"
```

> **Catatan Migrasi Supabase:** Saat menjalankan `php artisan migrate --force`, gunakan **Direct Connection** atau **Session Pooler** Supabase (port `5432`) agar DDL & *partial unique index* PostgreSQL berjalan lancar. Untuk traffic aplikasi harian dapat memakai Transaction Pooler (port `6543`) dengan `DB_SSLMODE=require`.

---

## 3. Langkah Build & Deploy

```bash
# 1. Install dependensi production (tanpa dev)
composer install --no-dev --optimize-autoloader
npm ci
npm run build

# 2. Generate application key (jika belum diset)
php artisan key:generate --force

# 3. Buat symlink storage publik untuk poster kegiatan & foto profil
php artisan storage:link

# 4. Jalankan migration & seeder awal (idempotent)
php artisan migrate --force
php artisan db:seed --class=InitialSetupSeeder --force

# 5. Cache konfigurasi, rute, dan view untuk performa maksimal
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 4. Checklist Keamanan Pra-Production

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, dan `SESSION_SECURE_COOKIE=true`
- [ ] Sertifikat SSL/HTTPS aktif (wajib untuk kamera QR HP)
- [ ] Hapus variabel `INITIAL_ADMIN_PASSWORD` dari `.env` setelah Admin Utama berhasil dibuat & password diubah
- [ ] Pastikan direktori `storage/` dan `bootstrap/cache/` dapat ditulis oleh user web server (`www-data` / PHP-FPM)
- [ ] Backup otomatis harian pada dashboard Supabase PostgreSQL aktif
- [ ] Ganti file placeholder logo resmi IPNU & IPPNU di `public/images/`
