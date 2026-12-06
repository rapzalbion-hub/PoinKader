@extends('layouts.app')

@section('title', 'Dashboard Admin Utama')
@section('page-title', 'Dashboard Admin Utama')
@section('page-subtitle', $activePeriod ? 'Periode Aktif: ' . $activePeriod->name : 'Ringkasan IPNU & IPPNU Desa Nglarangan')

@section('content')
<!-- Hero Banner Dashboard Utama (Full-Width Seamless Gradient Blend) -->
<div class="pk-dashboard-hero d-flex align-items-center">
    <img src="{{ asset('images/dashboard-utama-poinkader.webp') }}" alt="" aria-hidden="true" class="pk-dashboard-hero-media">
    <div class="pk-dashboard-hero-content">
        <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2" style="background:var(--pk-light-green);color:var(--pk-primary-dark);font-size:0.78rem;font-weight:600;">
            <i class="bi bi-stars"></i>
            <span>{{ $activePeriod ? $activePeriod->name : 'PR IPNU & IPPNU Desa Nglarangan' }}</span>
        </div>
        <h2 class="h4 mb-1" style="color:var(--pk-heading);">Selamat Datang, {{ auth()->user()->name }}</h2>
        <p class="small text-secondary mb-3">
            Mencatat Aktivitas, Mengapresiasi Kontribusi, Membangun Kader IPNU &amp; IPPNU Desa Nglarangan yang Aktif.
        </p>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.activities.create') }}" class="btn btn-emerald btn-sm">
                <i class="bi bi-calendar-plus-fill"></i> Buat Kegiatan
            </a>
            <a href="{{ route('admin.attendances.index') }}" class="btn btn-outline-emerald btn-sm">
                <i class="bi bi-qr-code-scan"></i> Verifikasi Presensi ({{ $attendanceStats['pending'] }})
            </a>
            <a href="{{ route('admin.members.create') }}" class="btn btn-light border btn-sm">
                <i class="bi bi-person-plus-fill"></i> Tambah Anggota
            </a>
        </div>
    </div>
</div>

<!-- Row 1: KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Total Anggota"
            :value="number_format($stats['total_members'])"
            icon="bi-people-fill"
            variant="emerald"
            :subtitle="$stats['active_members'] . ' akun aktif'"
        />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Anggota IPNU / IPPNU"
            :value="number_format($stats['ipnu_members']) . ' / ' . number_format($stats['ippnu_members'])"
            icon="bi-diagram-3-fill"
            variant="info"
            subtitle="Kader Putra / Kader Putri"
        />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Total Pengurus"
            :value="number_format($stats['total_pengurus'])"
            icon="bi-person-badge-fill"
            variant="slate"
            subtitle="Akun pengelola aktif"
        />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Total Kegiatan"
            :value="number_format($stats['total_activities'])"
            icon="bi-calendar-event-fill"
            variant="warning"
            subtitle="Semua agenda terdata"
        />
    </div>
    <div class="col-6 col-xl-4">
        <x-stat-card
            label="Kehadiran Disetujui"
            :value="number_format($stats['total_attendances'])"
            icon="bi-check2-circle"
            variant="emerald"
            :subtitle="$attendanceStats['pending'] . ' menunggu verifikasi'"
        />
    </div>
    <div class="col-6 col-xl-4">
        <x-stat-card
            label="Total Poin Diberikan"
            :value="number_format($stats['total_points'])"
            icon="bi-coin"
            variant="warning"
            subtitle="Akumulasi ledger poin"
        />
    </div>
    <div class="col-12 col-xl-4">
        <div class="pk-stat-card d-flex flex-column justify-content-between">
            <div class="small fw-semibold text-secondary text-uppercase" style="letter-spacing:0.04em;font-size:0.74rem;">Statistik Verifikasi Presensi</div>
            <div class="d-flex flex-wrap gap-2 mt-2">
                <x-status-badge type="warning" icon="bi-hourglass-split">Pending: {{ $attendanceStats['pending'] }}</x-status-badge>
                <x-status-badge type="success" icon="bi-check-circle">Disetujui: {{ $attendanceStats['approved'] }}</x-status-badge>
                <x-status-badge type="danger" icon="bi-x-circle">Ditolak: {{ $attendanceStats['rejected'] }}</x-status-badge>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Charts -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <div>
                    <h2 class="h6 mb-0">Grafik Kegiatan &amp; Aktivitas Kehadiran (6 Bulan Terakhir)</h2>
                    <div class="small text-secondary">Perbandingan jumlah kegiatan dan kehadiran terverifikasi</div>
                </div>
            </div>
            <div class="pk-card-body">
                <canvas id="adminTrendChart" height="110"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <div>
                    <h2 class="h6 mb-0">Komposisi Kader</h2>
                    <div class="small text-secondary">Distribusi IPNU &amp; IPPNU</div>
                </div>
            </div>
            <div class="pk-card-body d-flex flex-column align-items-center justify-content-center">
                <div style="max-width:220px;width:100%;">
                    <canvas id="adminOrgChart"></canvas>
                </div>
                <div class="d-flex gap-3 mt-3 small">
                    <span><i class="bi bi-circle-fill me-1" style="color:#047857;"></i>IPNU: <strong>{{ $stats['ipnu_members'] }}</strong></span>
                    <span><i class="bi bi-circle-fill me-1" style="color:#10B981;"></i>IPPNU: <strong>{{ $stats['ippnu_members'] }}</strong></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Top Members, Recent Activities, Recent Logs -->
<div class="row g-3">
    <div class="col-lg-4">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <h2 class="h6 mb-0">Anggota Paling Aktif</h2>
                <a href="{{ route('admin.members.index') }}" class="small text-decoration-none fw-semibold" style="color:var(--pk-primary);">Kelola</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($topMembers as $index => $member)
                    <a href="{{ route('admin.members.show', $member) }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between py-3 px-3">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="pk-step-number" style="width:28px;height:28px;font-size:0.8rem;">{{ $index + 1 }}</span>
                            <div class="min-w-0">
                                <div class="fw-semibold small text-dark text-truncate">{{ $member->full_name }}</div>
                                <span class="pk-badge pk-badge-{{ strtolower($member->organization->value) }}" style="font-size:0.68rem;padding:0.15rem 0.5rem;">
                                    {{ $member->organization->value }}
                                </span>
                            </div>
                        </div>
                        <span class="fw-bold small" style="color:var(--pk-primary);">{{ number_format((int) $member->total_points) }} pt</span>
                    </a>
                @empty
                    <x-empty-state icon="bi-people" title="Belum ada kader" description="Tambahkan akun anggota untuk melihat kader teraktif." />
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <h2 class="h6 mb-0">Kegiatan Terbaru</h2>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentActivities as $activity)
                    <div class="list-group-item py-3 px-3">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="fw-semibold small text-dark">{{ $activity->title }}</div>
                            <x-status-badge :type="$activity->status->badgeColor()">{{ $activity->status->label() }}</x-status-badge>
                        </div>
                        <div class="small text-secondary mt-1">
                            <i class="bi bi-calendar3 me-1"></i>{{ $activity->activity_date->translatedFormat('d M Y') }}
                            &middot; {{ $activity->target_organization->label() }}
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="bi-calendar-event" title="Belum ada kegiatan" description="Kegiatan terbaru akan tampil di sini." />
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <h2 class="h6 mb-0">Aktivitas Sistem Terbaru</h2>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentLogs as $log)
                    <div class="list-group-item py-3 px-3">
                        <div class="small text-dark fw-medium">{{ $log->description }}</div>
                        <div class="text-secondary mt-1" style="font-size:0.75rem;">
                            <i class="bi bi-clock me-1"></i>{{ $log->created_at->diffForHumans() }}
                            @if($log->actor)
                                &middot; {{ $log->actor->username }}
                            @endif
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="bi-shield-check" title="Belum ada aktivitas" description="Log aktivitas sistem akan tercatat di sini." />
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.Chart === 'undefined') return;

    const trendCtx = document.getElementById('adminTrendChart');
    if (trendCtx) {
        new window.Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'Kehadiran Disetujui',
                        data: @json($attendanceTrend),
                        backgroundColor: '#047857',
                        borderRadius: 6,
                    },
                    {
                        label: 'Jumlah Kegiatan',
                        data: @json($activityTrend),
                        backgroundColor: '#10B981',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const orgCtx = document.getElementById('adminOrgChart');
    if (orgCtx) {
        const ipnu = {{ (int) $stats['ipnu_members'] }};
        const ippnu = {{ (int) $stats['ippnu_members'] }};
        new window.Chart(orgCtx, {
            type: 'doughnut',
            data: {
                labels: ['IPNU', 'IPPNU'],
                datasets: [{
                    data: (ipnu + ippnu) > 0 ? [ipnu, ippnu] : [1, 1],
                    backgroundColor: ['#047857', '#10B981'],
                    borderWidth: 0
                }]
            },
            options: {
                cutout: '66%',
                plugins: { legend: { display: false } }
            }
        });
    }
});
</script>
@endpush
