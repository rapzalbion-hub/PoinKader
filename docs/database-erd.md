# Rancangan Database & ERD — POIN KADER

Database menggunakan **PostgreSQL** (Laragon lokal untuk pengembangan dan Supabase PostgreSQL untuk production). Seluruh skema dirancang normal, konsisten, menggunakan *foreign key*, *unique constraint*, *partial unique index*, *index* pencarian/filter, dan *timestamp*.

---

## 1. Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    users ||--o| members : "memiliki profil kader"
    users ||--o{ periods : "dibuat oleh"
    users ||--o{ activities : "dibuat oleh"
    users ||--o{ qr_attendance_sessions : "dibuka oleh"
    users ||--o{ attendances : "diverifikasi oleh"
    users ||--o{ point_transactions : "dicatat oleh"
    users ||--o{ member_badges : "diberikan oleh"
    users ||--o{ notifications : "menerima"
    users ||--o{ audit_logs : "melakukan aksi"
    users ||--o{ app_settings : "memperbarui"

    periods ||--o{ activities : "menaungi"
    periods ||--o{ point_transactions : "mencakup"
    periods ||--o{ member_badges : "periode penghargaan"

    activity_categories ||--o{ activities : "mengelompokkan"
    activity_categories ||--o{ point_rules : "aturan poin kategori"
    activity_categories ||--o{ badges : "syarat kategori"

    point_rules ||--o{ activities : "aturan default kegiatan"
    point_rules ||--o{ point_transactions : "referensi aturan"

    activities ||--o{ qr_attendance_sessions : "memiliki sesi QR"
    activities ||--o{ attendances : "memiliki presensi"
    activities ||--o{ point_transactions : "sumber poin"

    qr_attendance_sessions ||--o{ attendances : "mencatat presensi"

    members ||--o{ attendances : "melakukan presensi"
    members ||--o{ point_transactions : "memiliki ledger poin"
    members ||--o{ member_badges : "memperoleh badge"

    attendances ||--o{ point_transactions : "menghasilkan transaksi EARN"
    point_transactions ||--o| point_transactions : "reversal dari"
    badges ||--o{ member_badges : "diberikan ke kader"
```

---

## 2. Daftar Tabel & Spesifikasi Kolom

### 2.1 `users` (Akun Autentikasi)
Memisahkan akun autentikasi dari profil keanggotaan.
- `id` — BIGSERIAL PK
- `name` — VARCHAR(255) NOT NULL
- `username` — VARCHAR(100) UNIQUE NOT NULL
- `email` — VARCHAR(255) UNIQUE NOT NULL
- `password` — VARCHAR(255) NOT NULL (bcrypt/argon2)
- `role` — VARCHAR(20) NOT NULL (`admin_utama`, `pengurus`, `anggota`) — **indexed**
- `is_active` — BOOLEAN DEFAULT TRUE — **indexed**
- `avatar_path` — VARCHAR(255) NULL
- `last_login_at` — TIMESTAMP NULL
- `remember_token` — VARCHAR(100) NULL
- `email_verified_at` — TIMESTAMP NULL
- `created_at`, `updated_at` — TIMESTAMP

### 2.2 `members` (Profil Kader IPNU & IPPNU)
- `id` — BIGSERIAL PK
- `user_id` — BIGINT UNIQUE NOT NULL FK → `users.id` (`ON DELETE RESTRICT`)
- `member_code` — VARCHAR(50) UNIQUE NULL (Nomor Identitas Anggota / NIA / NISN / NIM)
- `full_name` — VARCHAR(255) NOT NULL — **indexed**
- `organization` — VARCHAR(10) NOT NULL (`IPNU`, `IPPNU`) — **indexed**
- `gender` — VARCHAR(1) NOT NULL (`L` untuk IPNU, `P` untuk IPPNU)
- `phone` — VARCHAR(30) NULL
- `address` — TEXT NULL
- `photo_path` — VARCHAR(255) NULL
- `joined_at` — DATE NOT NULL
- `status` — VARCHAR(20) DEFAULT `active` (`active`, `inactive`) — **indexed**
- `created_at`, `updated_at` — TIMESTAMP
- **Catatan integritas:** Total poin tidak disimpan di tabel ini melainkan dihitung dari `point_transactions`. Data tidak dihapus permanen jika sudah memiliki riwayat `attendances` atau `point_transactions` (gunakan nonaktif).

### 2.3 `periods` (Periode Kepengurusan — 2 Tahun)
- `id` — BIGSERIAL PK
- `name` — VARCHAR(150) UNIQUE NOT NULL (contoh: `Periode 2025–2027`)
- `start_date` — DATE NOT NULL
- `end_date` — DATE NOT NULL
- `status` — VARCHAR(20) DEFAULT `upcoming` (`upcoming`, `active`, `archived`) — **indexed**
- `is_active` — BOOLEAN DEFAULT FALSE — **indexed**
- `description` — TEXT NULL
- `created_by` — BIGINT NULL FK → `users.id` (`ON DELETE SET NULL`)
- `created_at`, `updated_at` — TIMESTAMP
- **Partial Unique Index PostgreSQL:** Hanya boleh ada maksimal 1 periode dengan `is_active = true` (`WHERE is_active = true`).

### 2.4 `activity_categories` (Kategori Kegiatan)
- `id` — BIGSERIAL PK
- `name` — VARCHAR(100) UNIQUE NOT NULL
- `slug` — VARCHAR(120) UNIQUE NOT NULL
- `description` — TEXT NULL
- `is_active` — BOOLEAN DEFAULT TRUE — **indexed**
- `created_at`, `updated_at` — TIMESTAMP

### 2.5 `point_rules` (Aturan Poin Global — Dikelola Admin Utama)
- `id` — BIGSERIAL PK
- `code` — VARCHAR(50) UNIQUE NOT NULL (`rapat`, `kajian`, `bakti_sosial`, `pelatihan`, `panitia`, `pemateri`, dll.)
- `name` — VARCHAR(100) NOT NULL
- `category_id` — BIGINT NULL FK → `activity_categories.id` (`ON DELETE SET NULL`)
- `role_type` — VARCHAR(30) DEFAULT `peserta` (`peserta`, `panitia`, `pemateri`)
- `points` — INTEGER NOT NULL
- `description` — TEXT NULL
- `is_active` — BOOLEAN DEFAULT TRUE — **indexed**
- `updated_by` — BIGINT NULL FK → `users.id` (`ON DELETE SET NULL`)
- `created_at`, `updated_at` — TIMESTAMP

### 2.6 `activities` (Kegiatan IPNU / IPPNU / Gabungan)
- `id` — BIGSERIAL PK
- `period_id` — BIGINT NOT NULL FK → `periods.id` (`ON DELETE RESTRICT`) — **indexed**
- `category_id` — BIGINT NOT NULL FK → `activity_categories.id` (`ON DELETE RESTRICT`) — **indexed**
- `point_rule_id` — BIGINT NULL FK → `point_rules.id` (`ON DELETE SET NULL`)
- `title` — VARCHAR(255) NOT NULL
- `slug` — VARCHAR(255) UNIQUE NOT NULL
- `description` — TEXT NULL
- `poster_path` — VARCHAR(255) NULL
- `activity_date` — DATE NOT NULL — **indexed**
- `start_time` — TIME NOT NULL
- `end_time` — TIME NOT NULL
- `location` — VARCHAR(255) NOT NULL
- `organizer` — VARCHAR(150) NOT NULL
- `target_organization` — VARCHAR(20) NOT NULL (`IPNU`, `IPPNU`, `GABUNGAN`) — **indexed**
- `capacity` — INTEGER NULL
- `status` — VARCHAR(20) DEFAULT `draft` (`draft`, `published`, `ongoing`, `completed`, `cancelled`) — **indexed**
- `created_by` — BIGINT NOT NULL FK → `users.id` (`ON DELETE RESTRICT`)
- `updated_by` — BIGINT NULL FK → `users.id` (`ON DELETE SET NULL`)
- `archived_at` — TIMESTAMP NULL — **indexed**
- `created_at`, `updated_at` — TIMESTAMP

### 2.7 `qr_attendance_sessions` (Sesi Presensi QR Code)
- `id` — BIGSERIAL PK
- `activity_id` — BIGINT NOT NULL FK → `activities.id` (`ON DELETE RESTRICT`) — **indexed**
- `title` — VARCHAR(150) NOT NULL DEFAULT `'Sesi Utama'`
- `token_hash` — VARCHAR(64) UNIQUE NOT NULL (SHA-256 dari token kriptografis 64 hex)
- `token_encrypted` — TEXT NULL (enkripsi Laravel `Crypt` untuk merender ulang QR saat sesi `open`; dihapus/di-null-kan saat sesi ditutup)
- `manual_code_hash` — VARCHAR(64) UNIQUE NOT NULL (SHA-256 dari kode presensi manual)
- `manual_code_encrypted` — TEXT NULL (tampil untuk Pengurus saat sesi `open`)
- `opened_by` — BIGINT NOT NULL FK → `users.id` (`ON DELETE RESTRICT`)
- `opened_at` — TIMESTAMP NOT NULL
- `expires_at` — TIMESTAMP NOT NULL — **indexed**
- `closed_at` — TIMESTAMP NULL
- `closed_by` — BIGINT NULL FK → `users.id` (`ON DELETE SET NULL`)
- `status` — VARCHAR(20) DEFAULT `open` (`open`, `closed`, `expired`) — **indexed**
- `created_at`, `updated_at` — TIMESTAMP

### 2.8 `attendances` (Data Presensi & Verifikasi)
- `id` — BIGSERIAL PK
- `activity_id` — BIGINT NOT NULL FK → `activities.id` (`ON DELETE RESTRICT`) — **indexed**
- `qr_session_id` — BIGINT NOT NULL FK → `qr_attendance_sessions.id` (`ON DELETE RESTRICT`) — **indexed**
- `member_id` — BIGINT NOT NULL FK → `members.id` (`ON DELETE RESTRICT`) — **indexed**
- `participation_role` — VARCHAR(30) DEFAULT `peserta` (`peserta`, `panitia`, `pemateri`)
- `check_in_method` — VARCHAR(20) NOT NULL (`qr_scan`, `manual_code`)
- `checked_in_at` — TIMESTAMP NOT NULL — **indexed**
- `status` — VARCHAR(20) DEFAULT `pending` (`pending`, `approved`, `rejected`) — **indexed**
- `verified_by` — BIGINT NULL FK → `users.id` (`ON DELETE SET NULL`)
- `verified_at` — TIMESTAMP NULL
- `rejection_reason` — TEXT NULL (wajib saat `status = rejected`)
- `notes` — TEXT NULL
- `created_at`, `updated_at` — TIMESTAMP
- **Unique Constraint:** `UNIQUE (qr_session_id, member_id)` — menjamin satu kader hanya dapat melakukan presensi satu kali per sesi QR.

### 2.9 `point_transactions` (Ledger Transaksi Poin — Immutable)
- `id` — BIGSERIAL PK
- `member_id` — BIGINT NOT NULL FK → `members.id` (`ON DELETE RESTRICT`) — **indexed**
- `period_id` — BIGINT NOT NULL FK → `periods.id` (`ON DELETE RESTRICT`) — **indexed**
- `activity_id` — BIGINT NULL FK → `activities.id` (`ON DELETE RESTRICT`)
- `attendance_id` — BIGINT NULL FK → `attendances.id` (`ON DELETE RESTRICT`)
- `point_rule_id` — BIGINT NULL FK → `point_rules.id` (`ON DELETE SET NULL`)
- `reversed_transaction_id` — BIGINT NULL FK → `point_transactions.id` (`ON DELETE RESTRICT`)
- `transaction_type` — VARCHAR(20) NOT NULL (`EARN`, `ADJUSTMENT`, `REVERSAL`) — **indexed**
- `points` — INTEGER NOT NULL
- `reason` — TEXT NOT NULL
- `transacted_at` — TIMESTAMP NOT NULL — **indexed**
- `created_by` — BIGINT NOT NULL FK → `users.id` (`ON DELETE RESTRICT`)
- `created_at` — TIMESTAMP NOT NULL
- **Partial Unique Index PostgreSQL:** `UNIQUE (attendance_id) WHERE attendance_id IS NOT NULL AND transaction_type = 'EARN'` — jaminan di level database bahwa presensi yang sama tidak pernah menghasilkan poin `EARN` dua kali.
- **Composite Index:** `(period_id, transacted_at, member_id)` untuk performa query Leaderboard Bulanan & Periode.

### 2.10 `badges` (Master Badge & Penghargaan)
- `id` — BIGSERIAL PK
- `code` — VARCHAR(60) UNIQUE NOT NULL
- `name` — VARCHAR(100) NOT NULL
- `description` — TEXT NULL
- `icon` — VARCHAR(80) DEFAULT `'bi-award-fill'`
- `color` — VARCHAR(30) DEFAULT `'emerald'`
- `rule_type` — VARCHAR(40) NOT NULL (`manual`, `min_points`, `min_attendances`, `category_attendances`)
- `rule_threshold` — INTEGER NULL
- `rule_category_id` — BIGINT NULL FK → `activity_categories.id` (`ON DELETE SET NULL`)
- `is_active` — BOOLEAN DEFAULT TRUE
- `created_at`, `updated_at` — TIMESTAMP

### 2.11 `member_badges` (Perolehan Badge Anggota)
- `id` — BIGSERIAL PK
- `member_id` — BIGINT NOT NULL FK → `members.id` (`ON DELETE RESTRICT`)
- `badge_id` — BIGINT NOT NULL FK → `badges.id` (`ON DELETE RESTRICT`)
- `period_id` — BIGINT NULL FK → `periods.id` (`ON DELETE SET NULL`)
- `awarded_by` — BIGINT NULL FK → `users.id` (`ON DELETE SET NULL`)
- `award_reason` — TEXT NULL
- `awarded_at` — TIMESTAMP NOT NULL
- `created_at`, `updated_at` — TIMESTAMP
- **Unique Constraint:** `UNIQUE (member_id, badge_id)`

### 2.12 `notifications` (Notifikasi Pengguna)
- `id` — BIGSERIAL PK
- `user_id` — BIGINT NOT NULL FK → `users.id` (`ON DELETE CASCADE`) — **indexed**
- `type` — VARCHAR(50) NOT NULL
- `title` — VARCHAR(180) NOT NULL
- `message` — TEXT NOT NULL
- `action_url` — VARCHAR(255) NULL
- `data` — JSONB NULL
- `read_at` — TIMESTAMP NULL — **indexed**
- `created_at`, `updated_at` — TIMESTAMP
- **Composite Index:** `(user_id, read_at, created_at)`

### 2.13 `audit_logs` (Log Audit Sistem — Immutable)
- `id` — BIGSERIAL PK
- `actor_id` — BIGINT NULL FK → `users.id` (`ON DELETE SET NULL`) — **indexed**
- `actor_role` — VARCHAR(20) NULL
- `action` — VARCHAR(80) NOT NULL — **indexed**
- `auditable_type` — VARCHAR(120) NULL — **indexed**
- `auditable_id` — BIGINT NULL
- `description` — TEXT NOT NULL
- `old_values` — JSONB NULL
- `new_values` — JSONB NULL
- `ip_address` — VARCHAR(45) NULL
- `user_agent` — TEXT NULL
- `created_at` — TIMESTAMP NOT NULL — **indexed**

### 2.14 `app_settings` (Pengaturan Aplikasi)
- `id` — BIGSERIAL PK
- `key` — VARCHAR(100) UNIQUE NOT NULL
- `value` — TEXT NULL
- `group` — VARCHAR(50) DEFAULT `'general'`
- `description` — TEXT NULL
- `updated_by` — BIGINT NULL FK → `users.id` (`ON DELETE SET NULL`)
- `created_at`, `updated_at` — TIMESTAMP

---

## 3. Aturan Tie-Breaker Leaderboard

Ketika dua atau lebih kader memiliki **total poin sama** pada Leaderboard Bulanan maupun Leaderboard Periode Kepengurusan:
1. Total poin tertinggi (`SUM(points) DESC`).
2. Jumlah presensi disetujui (`approved`) terbanyak dalam rentang waktu tersebut (`DESC`).
3. Waktu pencapaian transaksi poin terakhir lebih awal (`MAX(transacted_at) ASC`) — yang mencapai skor tersebut lebih dulu berada di atas.
4. Urutan abjad nama lengkap (`full_name ASC`) sebagai penentu terakhir yang deterministik.
