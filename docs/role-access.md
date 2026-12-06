# Matriks Role & Hak Akses — POIN KADER

Aplikasi memiliki tepat **3 Role utama**: `admin_utama`, `pengurus`, dan `anggota`.  
Organisasi (`IPNU` / `IPPNU`) adalah atribut profil anggota, **bukan role tambahan**.  
Seluruh pembatasan diterapkan di sisi backend menggunakan **Middleware**, **Policies**, dan **Gates**.

---

## 1. Aturan Pembuatan Akun & Autentikasi

| Aturan | Ketentuan |
|---|---|
| Registrasi Publik | **Dilarang / Tidak tersedia** |
| Pembuatan Akun Admin Utama Pertama | Melalui Seeder / perintah CLI instalasi yang aman |
| Siapa yang membuat akun Pengurus? | **Hanya Admin Utama** |
| Siapa yang membuat akun Anggota? | **Admin Utama** dan **Pengurus** |
| Login | Menggunakan `username` **atau** `email` + `password` |
| Akun Nonaktif | Ditolak saat login dan otomatis dikeluarkan jika dinonaktifkan saat sesi aktif |

---

## 2. Matriks Hak Akses Fitur per Role

| Modul / Fitur | Admin Utama | Pengurus | Anggota |
|---|:---:|:---:|:---:|
| Landing Page & Login | ✅ | ✅ | ✅ |
| Dashboard Admin Utama | ✅ | ❌ (403) | ❌ (403) |
| Dashboard Pengurus | ❌ (redirect/admin) | ✅ | ❌ (403) |
| Dashboard Anggota | ❌ (redirect/admin) | ❌ (403) | ✅ |
| Lihat & Kelola Akun Pengurus (CRUD) | ✅ | ❌ (403) | ❌ (403) |
| Lihat & Kelola Akun Anggota (CRUD, Nonaktif/Aktif) | ✅ | ✅ | ❌ (403) |
| Detail & Riwayat Aktivitas Anggota Lain | ✅ | ✅ | ❌ (403) |
| Kelola Kategori Kegiatan | ✅ | ❌ (403) | ❌ (403) |
| Kelola Kegiatan (CRUD, Poster, Status) | ✅ | ✅ | ❌ (403) |
| Lihat Daftar & Detail Kegiatan Publik sesuai Organisasi | ✅ | ✅ | ✅ |
| Buka / Tutup Sesi Presensi QR Code | ✅ | ✅ | ❌ (403) |
| Scan QR Code / Input Kode Presensi Manual | ❌ | ❌ | ✅ |
| Verifikasi Presensi (Setujui / Tolak + Alasan) | ✅ | ✅ | ❌ (403) |
| Lihat Riwayat Presensi Pribadi | ❌ | ❌ | ✅ |
| Kelola Aturan Poin Global | ✅ | ❌ (403) | ❌ (403) |
| Koreksi Poin Manual (`ADJUSTMENT` / `REVERSAL`) | ✅ | ❌ (403) | ❌ (403) |
| Lihat Riwayat Transaksi Poin (Semua) | ✅ | ✅ (Read-only) | ❌ (403) |
| Lihat Total & Riwayat Poin Pribadi | ❌ | ❌ | ✅ |
| Kelola Periode Kepengurusan (2 Tahun) | ✅ | ❌ (403) | ❌ (403) |
| Lihat Leaderboard Bulanan & Periode (IPNU/IPPNU/Gabungan) | ✅ | ✅ | ✅ |
| Kelola Badge & Pemberian Badge Manual | ✅ | ❌ (403) | ❌ (403) |
| Lihat Badge Pribadi | ✅ (di detail anggota) | ✅ (di detail anggota) | ✅ |
| Notifikasi Pribadi (Isolasi `user_id`) | ✅ (milik sendiri) | ✅ (milik sendiri) | ✅ (milik sendiri) |
| Laporan Operasional (Anggota, Kegiatan, Presensi, Poin, Leaderboard) | ✅ | ✅ | ❌ (403) |
| Ekspor Laporan PDF & Excel | ✅ | ❌ (403) | ❌ (403) |
| Audit Log Sistem (Read-only, Immutable) | ✅ | ❌ (403) | ❌ (403) |
| Pengaturan Aplikasi | ✅ | ❌ (403) | ❌ (403) |
| Kelola Profil & Ubah Password Sendiri | ✅ | ✅ | ✅ |

---

## 3. Lapisan Proteksi Backend

1. **Middleware `EnsureUserIsActive`**: Memastikan `auth()->user()->is_active === true` pada setiap request terautentikasi.
2. **Middleware `EnsureUserHasRole`**: Memvalidasi role secara ketat pada setiap grup rute (`/admin/*`, `/pengurus/*`, `/anggota/*`).
3. **Policies & Gates**:
   - `UserPolicy`: Mencegah Pengurus membuat/mengedit/menonaktifkan akun `admin_utama` atau `pengurus`; mencegah Admin Utama menonaktifkan akunnya sendiri.
   - `MemberPolicy`: Anggota hanya boleh melihat profilnya sendiri.
   - `ActivityPolicy`: Anggota hanya boleh melihat kegiatan berstatus `published`/`ongoing`/`completed` yang `target_organization`-nya `GABUNGAN` atau sesuai dengan `member->organization`.
   - `NotificationPolicy`: Pengguna hanya boleh membaca/menandai baca notifikasi miliknya sendiri (`$notification->user_id === $user->id`).
   - `AttendancePolicy`: Anggota hanya boleh melihat riwayat presensinya sendiri; hanya Admin Utama & Pengurus yang dapat memverifikasi.
