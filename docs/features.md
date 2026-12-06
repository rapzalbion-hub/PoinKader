# Daftar Fitur Berdasarkan Role — POIN KADER

Dokumen ini merangkum seluruh fitur aplikasi **POIN KADER — Sistem Apresiasi dan Monitoring Aktivitas Kader IPNU & IPPNU Desa Nglarangan**.

---

## 1. Area Publik & Autentikasi

- **Landing Page**: Identitas IPNU & IPPNU Desa Nglarangan, placeholder logo resmi yang mudah diganti (`public/images/logo-ipnu.svg` & `logo-ippnu.svg`), tagline aplikasi, ilustrasi kader laki-laki & perempuan, penjelasan sistem poin, alur presensi QR Code, tombol Login, dan footer.
- **Autentikasi**: Login dengan username atau email + password, proteksi CSRF, hashing password, session regeneration & invalidation saat logout, fitur ubah password, tanpa registrasi publik.

---

## 2. Fitur Admin Utama

1. **Dashboard Admin Utama**: Statistik total anggota, IPNU, IPPNU, pengurus, kegiatan, kehadiran, total poin; grafik aktivitas & kegiatan (Chart.js); statistik presensi; daftar anggota teraktif, kegiatan terbaru, aktivitas terbaru.
2. **Manajemen Pengguna & Pengurus**: CRUD akun Pengurus dan Anggota, aktivasi/nonaktivasi akun.
3. **Manajemen Anggota**: Daftar, tambah, edit, detail, nonaktifkan/aktifkan kembali, pencarian nama/NIA, filter IPNU/IPPNU & status, pagination, riwayat aktivitas & badge.
4. **Manajemen Kategori Kegiatan**: CRUD kategori kegiatan (Rapat, Kajian, Pelatihan, Pendidikan & Kaderisasi, Bakti Sosial, Kegiatan Organisasi, Lainnya).
5. **Manajemen Kegiatan**: CRUD kegiatan, upload poster, target peserta (IPNU, IPPNU, Gabungan), kapasitas, status kegiatan, arsip aman.
6. **Sistem Presensi QR Code & Verifikasi**: Buka/tutup sesi QR bertoken unik & waktu kedaluwarsa, kode presensi manual, dashboard verifikasi (Pending, Approved, Rejected dengan alasan wajib), riwayat verifikasi.
7. **Sistem Poin & Koreksi**: CRUD aturan poin global, ledger transaksi poin (`EARN`, `ADJUSTMENT`, `REVERSAL`), koreksi poin manual beralasan.
8. **Periode Kepengurusan (2 Tahun)**: CRUD periode, aktivasi periode berjalan, pelestarian riwayat periode lama.
9. **Badge & Penghargaan**: CRUD badge, aturan otomatis, pemberian badge manual.
10. **Leaderboard**: Leaderboard bulanan dan leaderboard periode kepengurusan dengan filter IPNU, IPPNU, dan Gabungan.
11. **Laporan & Ekspor**: Laporan anggota, kegiatan, kehadiran, poin, leaderboard, aktivitas anggota dengan filter tanggal, organisasi, kegiatan, periode, serta ekspor **PDF** dan **Excel**.
12. **Audit Log**: Riwayat tak dapat diubah untuk seluruh aksi penting sistem.
13. **Pengaturan Aplikasi**: Konfigurasi nama desa, nama organisasi, tagline, dan parameter umum aplikasi.

---

## 3. Fitur Pengurus

1. **Dashboard Pengurus**: Jumlah anggota (total, IPNU, IPPNU), kegiatan mendatang & berlangsung, jumlah presensi menunggu verifikasi, ringkasan poin, daftar kegiatan & aktivitas terbaru.
2. **Manajemen Anggota**: Melihat data, menambah akun anggota baru, mengedit, detail, dan menonaktifkan/mengaktifkan anggota (dilarang membuat/mengedit Admin Utama atau Pengurus).
3. **Manajemen Kegiatan**: CRUD kegiatan, upload poster, status kegiatan, arsip aman.
4. **Sistem Presensi QR Code & Verifikasi**: Buka/tutup sesi presensi QR & kode manual, melihat daftar presensi, menyetujui atau menolak presensi anggota dengan alasan.
5. **Riwayat Poin (Read-only)**: Melihat riwayat transaksi poin tanpa mengubah aturan poin global.
6. **Leaderboard**: Melihat leaderboard bulanan dan periode kepengurusan (IPNU, IPPNU, Gabungan).
7. **Laporan Operasional**: Melihat laporan operasional sesuai filter.
8. **Profil Sendiri**: Mengelola profil dan mengubah password sendiri.

---

## 4. Fitur Anggota

1. **Dashboard Anggota**: Nama, foto profil, badge organisasi IPNU/IPPNU, total poin, peringkat leaderboard, jumlah kegiatan diikuti, jumlah presensi disetujui, badge diperoleh, kegiatan mendatang, riwayat aktivitas, notifikasi terbaru.
2. **Kegiatan**: Melihat daftar & detail kegiatan yang dipublikasikan dan sesuai target organisasinya.
3. **Presensi QR Code**: Memindai QR Code lewat kamera HP atau memasukkan kode presensi manual (otomatis berstatus Pending hingga diverifikasi Pengurus/Admin).
4. **Riwayat Presensi**: Melihat daftar presensi pribadi beserta status verifikasi (`Pending`, `Approved`, `Rejected`) dan alasan penolakan jika ada.
5. **Poin Pribadi**: Melihat total poin dan rincian ledger riwayat poin pribadi.
6. **Leaderboard**: Melihat leaderboard bulanan dan leaderboard periode kepengurusan (filter IPNU, IPPNU, Gabungan).
7. **Badge**: Melihat daftar badge yang telah diperoleh.
8. **Notifikasi**: Melihat dan menandai dibaca notifikasi pribadi (kegiatan baru, perubahan jadwal, presensi dikirim/disetujui/ditolak, poin masuk, badge diperoleh).
9. **Profil & Keamanan**: Mengelola profil pribadi (foto, nomor HP, alamat) dan mengubah password.
