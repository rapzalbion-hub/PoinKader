@extends('layouts.guest')

@section('title', 'POIN KADER — Sistem Apresiasi & Monitoring Kader IPNU & IPPNU Desa Nglarangan')

@section('content')
<div data-gsap-page="landing">
<!-- Navbar Publik -->
<nav class="navbar navbar-expand-lg pk-landing-nav sticky-top py-2">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none py-0" href="{{ route('landing') }}">
            <img src="{{ asset('images/logo-ipnu-ippnu-nglarangan.webp') }}" alt="Logo Resmi IPNU & IPPNU Ranting Nglarangan" height="42" style="width:auto;object-fit:contain;">
            <div class="ms-1 lh-sm">
                <div class="fw-bold" style="color:var(--pk-primary-dark);font-size:1.05rem;">POIN KADER</div>
                <div class="small text-secondary" style="font-size:0.74rem;">IPNU &amp; IPPNU Desa Nglarangan</div>
            </div>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#pkLandingNav" aria-controls="pkLandingNav" aria-expanded="false" aria-label="Buka Menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="pkLandingNav">
            <ul class="navbar-nav ms-auto me-lg-4 gap-lg-2 my-3 my-lg-0">
                <li class="nav-item"><a class="nav-link fw-medium text-secondary" href="#tentang">Tentang</a></li>
                <li class="nav-item"><a class="nav-link fw-medium text-secondary" href="#organisasi">IPNU &amp; IPPNU</a></li>
                <li class="nav-item"><a class="nav-link fw-medium text-secondary" href="#sistem-poin">Sistem Poin</a></li>
                <li class="nav-item"><a class="nav-link fw-medium text-secondary" href="#presensi-qr">Presensi QR</a></li>
            </ul>
            <div class="d-flex gap-2">
                @auth
                    <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="btn btn-emerald">
                        <i class="bi bi-speedometer2"></i> Masuk ke Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-emerald px-4">
                        <i class="bi bi-box-arrow-in-right"></i> Masuk Akun
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<!-- Hero Section (Full-Width Background Mentok Kiri-Kanan) -->
<section class="pk-hero" style="background-image: url('{{ asset('images/dashboard-utama-poinkader.webp') }}');">
    <div class="container pk-hero-inner">
        <div class="row align-items-center">
            <div class="col-lg-6 col-xl-6" data-gsap="hero">
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2" data-gsap-hero-item style="background:var(--pk-light-green);color:var(--pk-primary-dark);font-size:0.8rem;font-weight:600;">
                    <i class="bi bi-geo-alt-fill"></i>
                    <span>Pimpinan Ranting IPNU &amp; IPPNU Desa Nglarangan</span>
                </div>

                <h1 class="fw-bold mb-2" data-gsap-hero-item style="color:var(--pk-heading);font-size:clamp(1.75rem, 2.8vw, 2.45rem);line-height:1.18;">
                    POIN KADER — Sistem Apresiasi &amp; Monitoring Aktivitas Kader
                </h1>

                <p class="mb-2 fw-medium" data-gsap-hero-item style="color:var(--pk-primary);font-size:1rem;">
                    &ldquo;Mencatat Aktivitas, Mengapresiasi Kontribusi, Membangun Kader yang Aktif.&rdquo;
                </p>

                <p class="text-secondary small mb-3" data-gsap-hero-item style="line-height:1.65;font-size:0.94rem;">
                    Satu platform terintegrasi untuk mencatat kehadiran kegiatan melalui QR Code terverifikasi,
                    menghitung poin kontribusi secara transparan, memantau leaderboard bulanan dan periode kepengurusan,
                    serta mengapresiasi kader aktif IPNU &amp; IPPNU Desa Nglarangan.
                </p>

                <div class="d-flex flex-wrap gap-2 mb-3" data-gsap-hero-item>
                    @auth
                        <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="btn btn-emerald px-4 py-2">
                            <i class="bi bi-grid-1x2-fill"></i> Buka Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-emerald px-4 py-2">
                            <i class="bi bi-box-arrow-in-right"></i> Masuk ke Aplikasi
                        </a>
                    @endauth
                    <a href="#presensi-qr" class="btn btn-outline-emerald px-4 py-2">
                        <i class="bi bi-qr-code-scan"></i> Cara Kerja Presensi
                    </a>
                </div>

                <!-- Live DB Counters -->
                <div class="row g-2 pt-1" data-gsap-hero-item>
                    <div class="col-4">
                        <div class="p-2 px-3 rounded-3 border bg-white bg-opacity-90 shadow-sm">
                            <div class="fs-5 fw-bold" style="color:var(--pk-primary);" data-gsap-count="{{ $stats['total_members'] }}">{{ number_format($stats['total_members']) }}</div>
                            <div class="small text-secondary">Kader Aktif</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 px-3 rounded-3 border bg-white bg-opacity-90 shadow-sm">
                            <div class="fs-5 fw-bold" style="color:var(--pk-primary);">{{ number_format($stats['ipnu_members']) }} / {{ number_format($stats['ippnu_members']) }}</div>
                            <div class="small text-secondary">IPNU / IPPNU</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 px-3 rounded-3 border bg-white bg-opacity-90 shadow-sm">
                            <div class="fs-5 fw-bold" style="color:var(--pk-primary);" data-gsap-count="{{ $stats['total_activities'] }}">{{ number_format($stats['total_activities']) }}</div>
                            <div class="small text-secondary">Kegiatan Publik</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Tentang Aplikasi -->
<section id="tentang" class="py-5">
    <div class="container py-3">
        <div class="text-center mx-auto mb-5" style="max-width:680px;" data-gsap="reveal">
            <span class="pk-badge pk-badge-emerald mb-2">Fungsi Utama</span>
            <h2 class="h2 mb-3">Satu Sistem Terpadu untuk Organisasi Pelajar NU</h2>
            <p class="text-secondary mb-0">
                Dirancang khusus sesuai kebutuhan Pimpinan Ranting Desa Nglarangan agar pendataan kegiatan, kehadiran, poin, dan penghargaan kader berjalan tertib serta akuntabel.
            </p>
        </div>

        <div class="row g-4" data-gsap="stagger-group">
            <div class="col-md-6 col-lg-3" data-gsap="stagger-item">
                <div class="pk-card p-4 h-100">
                    <div class="pk-stat-icon pk-icon-emerald mb-3"><i class="bi bi-qr-code-scan"></i></div>
                    <h3 class="h6 mb-2">Presensi QR Terverifikasi</h3>
                    <p class="small text-secondary mb-0">QR Code dinamis berbatas waktu + kode manual dengan verifikasi Pengurus agar kehadiran benar-benar valid.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3" data-gsap="stagger-item">
                <div class="pk-card p-4 h-100">
                    <div class="pk-stat-icon pk-icon-info mb-3"><i class="bi bi-coin"></i></div>
                    <h3 class="h6 mb-2">Ledger Poin Transparan</h3>
                    <p class="small text-secondary mb-0">Setiap poin tercatat permanen layaknya buku kas, tanpa manipulasi dan anti-poin ganda.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3" data-gsap="stagger-item">
                <div class="pk-card p-4 h-100">
                    <div class="pk-stat-icon pk-icon-warning mb-3"><i class="bi bi-trophy-fill"></i></div>
                    <h3 class="h6 mb-2">Leaderboard &amp; Badge</h3>
                    <p class="small text-secondary mb-0">Peringkat bulanan dan periode kepengurusan 2 tahun dengan filter IPNU, IPPNU, maupun gabungan.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3" data-gsap="stagger-item">
                <div class="pk-card p-4 h-100">
                    <div class="pk-stat-icon pk-icon-slate mb-3"><i class="bi bi-file-earmark-bar-graph-fill"></i></div>
                    <h3 class="h6 mb-2">Laporan &amp; Audit Log</h3>
                    <p class="small text-secondary mb-0">Rekap aktivitas, kehadiran, dan ekspor laporan PDF/Excel lengkap dengan jejak audit sistem.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Informasi Organisasi IPNU & IPPNU -->
<section id="organisasi" class="py-5 bg-white border-top border-bottom">
    <div class="container py-3">
        <div class="text-center mx-auto mb-5" style="max-width:680px;" data-gsap="reveal">
            <span class="pk-badge pk-badge-emerald mb-2">Sinergi Organisasi</span>
            <h2 class="h2 mb-3">Terintegrasi untuk IPNU &amp; IPPNU Desa Nglarangan</h2>
            <p class="text-secondary mb-0">
                Mendukung penuh kegiatan khusus IPNU, kegiatan khusus IPPNU, maupun kegiatan gabungan dalam satu basis data yang rapi.
            </p>
        </div>

        <div class="row g-4" data-gsap="stagger-group">
            <div class="col-md-6" data-gsap="stagger-item">
                <div class="pk-card p-4 h-100">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="p-2 bg-white border rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:68px;height:78px;">
                            <img src="{{ asset('images/logo-ipnu.webp') }}" alt="Logo Resmi IPNU Desa Nglarangan" class="h-100 w-auto" style="object-fit:contain;">
                        </div>
                        <div>
                            <span class="pk-badge pk-badge-ipnu mb-1">IPNU</span>
                            <h3 class="h5 mb-0">Ikatan Pelajar Nahdlatul Ulama</h3>
                        </div>
                    </div>
                    <p class="text-secondary small mb-3" style="line-height:1.7;">
                        Wadah perjuangan pelajar putra Nahdlatul Ulama di Desa Nglarangan dalam menumbuhkan tradisi keilmuan, kaderisasi, kepemimpinan, dan pengabdian masyarakat.
                    </p>
                    <ul class="list-unstyled small text-secondary mb-0 d-grid gap-2">
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Pendataan khusus kader putra &amp; agenda IPNU</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Leaderboard &amp; laporan tersendiri maupun gabungan</li>
                    </ul>
                </div>
            </div>

            <div class="col-md-6" data-gsap="stagger-item">
                <div class="pk-card p-4 h-100">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="p-2 bg-white border rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:68px;height:78px;">
                            <img src="{{ asset('images/logo-ippnu.webp') }}" alt="Logo Resmi IPPNU Desa Nglarangan" class="h-100 w-auto" style="object-fit:contain;">
                        </div>
                        <div>
                            <span class="pk-badge pk-badge-ippnu mb-1">IPPNU</span>
                            <h3 class="h5 mb-0">Ikatan Pelajar Putri Nahdlatul Ulama</h3>
                        </div>
                    </div>
                    <p class="text-secondary small mb-3" style="line-height:1.7;">
                        Wadah pembinaan pelajar putri Nahdlatul Ulama di Desa Nglarangan untuk menguatkan akhlak, kecakapan organisasi, literasi, serta peran sosial pelajar putri.
                    </p>
                    <ul class="list-unstyled small text-secondary mb-0 d-grid gap-2">
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Pendataan khusus kader putri &amp; agenda IPPNU</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Sinergi penuh pada kegiatan gabungan bersama IPNU</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Sistem Poin & Alur Presensi QR -->
<section id="sistem-poin" class="py-5">
    <div class="container py-3">
        <div class="row g-5 align-items-start">
            <div class="col-lg-6" data-gsap="reveal">
                <span class="pk-badge pk-badge-emerald mb-2">Sistem Apresiasi</span>
                <h2 class="h2 mb-3">Aturan Poin Kontribusi Kader</h2>
                <p class="text-secondary mb-4">
                    Poin diberikan secara otomatis ke ledger kader setelah presensi diverifikasi dan disetujui oleh Pengurus atau Admin Utama.
                </p>

                <div class="pk-card overflow-hidden">
                    <div class="table-responsive">
                        <table class="table pk-table">
                            <thead>
                                <tr>
                                    <th>Jenis Kegiatan / Peran</th>
                                    <th class="text-end">Nilai Poin</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pointRules as $rule)
                                    <tr>
                                        <td class="fw-medium text-dark">{{ $rule->name }}</td>
                                        <td class="text-end">
                                            <span class="pk-badge pk-badge-emerald">+{{ $rule->points }} Poin</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center text-secondary py-4">Aturan poin belum dikonfigurasi.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6" id="presensi-qr">
                <span class="pk-badge pk-badge-emerald mb-2">Alur Presensi</span>
                <h2 class="h2 mb-3">Presensi QR Code yang Aman &amp; Akuntabel</h2>
                <p class="text-secondary mb-4">
                    Menggabungkan kemudahan scan QR kamera HP dengan pengawasan langsung Pengurus di lokasi kegiatan.
                </p>

                <div class="d-grid gap-3" data-gsap="stagger-group">
                    <div class="pk-card p-3 d-flex gap-3 align-items-start" data-gsap="stagger-item">
                        <span class="pk-step-number">1</span>
                        <div>
                            <div class="fw-semibold text-dark">Pengurus Membuka Sesi QR Code</div>
                            <div class="small text-secondary">Sistem menghasilkan token acak terenkripsi dengan waktu kedaluwarsa dan kode presensi manual cadangan.</div>
                        </div>
                    </div>
                    <div class="pk-card p-3 d-flex gap-3 align-items-start" data-gsap="stagger-item">
                        <span class="pk-step-number">2</span>
                        <div>
                            <div class="fw-semibold text-dark">Kader Login &amp; Scan QR via HP</div>
                            <div class="small text-secondary">Kader memindai QR Code atau memasukkan kode manual. Presensi tercatat dengan status <strong>Menunggu Verifikasi</strong>.</div>
                        </div>
                    </div>
                    <div class="pk-card p-3 d-flex gap-3 align-items-start" data-gsap="stagger-item">
                        <span class="pk-step-number">3</span>
                        <div>
                            <div class="fw-semibold text-dark">Verifikasi Pengurus / Admin Utama</div>
                            <div class="small text-secondary">Pengurus mencocokkan kehadiran fisik lalu menyetujui atau menolak (dengan alasan jelas).</div>
                        </div>
                    </div>
                    <div class="pk-card p-3 d-flex gap-3 align-items-start" data-gsap="stagger-item">
                        <span class="pk-step-number">4</span>
                        <div>
                            <div class="fw-semibold text-dark">Poin, Leaderboard &amp; Badge Diperbarui</div>
                            <div class="small text-secondary">Presensi disetujui otomatis menambah ledger poin kader, memperbarui peringkat, dan membuka badge prestasi.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="py-4 text-white" style="background-color:var(--pk-primary-dark);">
    <div class="container">
        <div class="row align-items-center g-3">
            <div class="col-md-7 d-flex align-items-center gap-3">
                <div class="bg-white rounded-3 p-1 flex-shrink-0" style="width:48px;height:52px;">
                    <img src="{{ asset('images/logo-ipnu-ippnu-nglarangan.webp') }}" alt="Logo IPNU IPPNU Desa Nglarangan" class="w-100 h-100" style="object-fit:contain;">
                </div>
                <div>
                    <div class="fw-bold fs-5">POIN KADER</div>
                    <div class="small" style="color:#D1FAE5;">
                        Sistem Apresiasi dan Monitoring Aktivitas Kader IPNU &amp; IPPNU Desa Nglarangan.
                    </div>
                </div>
            </div>
            <div class="col-md-5 text-md-end small" style="color:#A7F3D0;">
                <div>&copy; {{ date('Y') }} PR IPNU &amp; IPPNU Desa Nglarangan.</div>
                <div>Akun kader dikelola oleh Pengurus &amp; Admin Utama.</div>
            </div>
        </div>
    </div>
</footer>
</div>
@endsection
