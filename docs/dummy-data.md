# Data Demo POIN KADER

Seeder demo hanya boleh dijalankan pada environment `local` atau `testing`. Semua seeder data demo memeriksa environment dan berhenti dengan exception pada environment lain. `DatabaseSeeder` melewati seluruh seeder demo pada `production`.

## Akun Demo

Semua akun menggunakan password `password123` (disimpan sebagai hash Laravel).

| Peran | Username | Email | Profil organisasi |
|---|---|---|---|
| Admin Utama | `admin` | `admin@poinkader.test` | — |
| Pengurus | `pengurus.ipnu1` | `pengurus.ipnu1@poinkader.test` | IPNU |
| Pengurus | `pengurus.ipnu2` | `pengurus.ipnu2@poinkader.test` | IPNU |
| Pengurus | `pengurus.ippnu1` | `pengurus.ippnu1@poinkader.test` | IPPNU |
| Pengurus | `pengurus.ippnu2` | `pengurus.ippnu2@poinkader.test` | IPPNU |
| Anggota IPNU | `anggota.ipnu01`–`anggota.ipnu15` | `anggota.ipnu01@poinkader.test`–`anggota.ipnu15@poinkader.test` | IPNU |
| Anggota IPPNU | `anggota.ippnu01`–`anggota.ippnu15` | `anggota.ippnu01@poinkader.test`–`anggota.ippnu15@poinkader.test` | IPPNU |

Nama akun anggota adalah nama fiktif Indonesia. Pengurus memiliki profil anggota karena relasi aplikasi menghubungkan identitas organisasi ke tabel `members`; sehingga jumlah profil `members` adalah 34 (30 anggota dan 4 pengurus), sementara jumlah akun anggota tetap 30.

## Jumlah Data

- 35 akun: 1 Admin Utama, 4 Pengurus, 30 Anggota.
- 34 profil anggota dengan kode anggota dan data kontak dummy.
- 7 kategori, 9 aturan poin, 15 kegiatan.
- 2 periode kepengurusan dua tahun: satu aktif dan satu arsip.
- 11 sesi QR, 48 presensi pada kegiatan yang sudah selesai atau sedang berjalan (status approved, pending, dan rejected).
- Transaksi EARN untuk setiap presensi approved, satu ADJUSTMENT beserta satu REVERSAL.
- 8 badge dan badge yang diberikan sesuai capaian transaksi/presensi atau penghargaan demo manual.
- 36 notifikasi dan 32 audit log.

Data yang dibuat memakai `updateOrCreate`/`firstOrCreate` dan kunci bisnis stabil agar seeding ulang tidak membuat baris demo ganda. Seeder tidak menghapus data lama. Jangan menggunakan database produksi untuk pengujian.

## Seeder dan Urutan

`DatabaseSeeder` memanggil `InitialSetupSeeder`, lalu:

1. `UserSeeder`, `MemberSeeder`
2. `ActivityCategorySeeder`, `PeriodSeeder`, `PointRuleSeeder`, `ActivitySeeder`
3. `QrAttendanceSessionSeeder`, `AttendanceSeeder`, `PointTransactionSeeder`
4. `BadgeSeeder`, `MemberBadgeSeeder`, `NotificationSeeder`, `AuditLogSeeder`

Jalankan seluruh data demo:

```bash
php artisan db:seed
```

Jalankan salah satu seeder sesudah dependensinya tersedia:

```bash
php artisan db:seed --class=UserSeeder
php artisan db:seed --class=AttendanceSeeder
php artisan db:seed --class=PointTransactionSeeder
```

`AttendanceSeeder` memerlukan pengguna, profil anggota, kegiatan, dan sesi QR. `PointTransactionSeeder` memerlukan presensi serta aturan poin. `MemberBadgeSeeder` memerlukan ledger transaksi, presensi, dan badge.

## Pengujian

Konfigurasi `phpunit.xml` mengarahkan pengujian ke PostgreSQL `poin_kader_test`. Pastikan database testing tersebut kosong atau berisi data yang boleh direset oleh test suite sebelum menjalankan:

```bash
php artisan test
```

Jangan menjalankan `migrate:fresh` terhadap database yang berisi data penting. Untuk verifikasi login gunakan akun di atas pada environment lokal yang sudah dimigrasikan dan diseed.
