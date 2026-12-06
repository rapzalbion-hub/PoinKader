@extends('layouts.app')

@section('title', 'Dashboard Pengurus')
@section('page-title', 'Dashboard Pengurus')
@section('page-subtitle', $activePeriod ? 'Operasional Periode: ' . $activePeriod->name : 'Operasional Kader IPNU & IPPNU Desa Nglarangan')

@section('content')
<!-- Hero Banner Dashboard Pengurus (Full-Width Seamless Gradient Blend) -->
<div class="pk-dashboard-hero d-flex align-items-center">
    <img src="{{ asset('images/dashboard-utama-poinkader.webp') }}" alt="" aria-hidden="true" class="pk-dashboard-hero-media">
    <div class="pk-dashboard-hero-content">
        <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2" style="background:var(--pk-light-green);color:var(--pk-primary-dark);font-size:0.78rem;font-weight:600;">
            <i class="bi bi-shield-check"></i>
            <span>{{ $activePeriod ? $activePeriod->name : 'Operasional IPNU & IPPNU Desa Nglarangan' }}</span>
        </div>
        <h2 class="h4 mb-1" style="color:var(--pk-heading);">Halo, {{ auth()->user()->name }}</h2>
        <p class="small text-secondary mb-3">
            Kelola kegiatan, buka sesi presensi QR Code, dan verifikasi kehadiran kader IPNU &amp; IPPNU Desa Nglarangan.
        </p>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pengurus.activities.create') }}" class="btn btn-emerald btn-sm">
                <i class="bi bi-calendar-plus-fill"></i> Buat Kegiatan
            </a>
            <a href="{{ route('pengurus.attendances.index') }}" class="btn btn-outline-emerald btn-sm">
                <i class="bi bi-qr-code-scan"></i> Verifikasi Presensi ({{ $stats['pending_attendances'] }})
            </a>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Anggota Aktif"
            :value="number_format($stats['total_members'])"
            icon="bi-people-fill"
            variant="emerald"
            :subtitle="'IPNU: ' . $stats['ipnu_members'] . ' | IPPNU: ' . $stats['ippnu_members']"
        />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Kegiatan Mendatang"
            :value="number_format($stats['upcoming_activities'])"
            icon="bi-calendar-plus-fill"
            variant="info"
            :subtitle="$stats['ongoing_activities'] . ' sedang berlangsung'"
        />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Menunggu Verifikasi"
            :value="number_format($stats['pending_attendances'])"
            icon="bi-hourglass-split"
            variant="warning"
            subtitle="Presensi perlu dicek"
        />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Poin Periode Ini"
            :value="number_format($stats['period_points'])"
            icon="bi-coin"
            variant="emerald"
            subtitle="Akumulasi periode aktif"
        />
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <h2 class="h6 mb-0">Presensi Menunggu Verifikasi</h2>
                <a href="{{ route('pengurus.members.index') }}" class="btn btn-sm btn-soft-emerald">Data Anggota</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($pendingList as $attendance)
                    <div class="list-group-item py-3 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold small text-dark">{{ $attendance->member->full_name }}</div>
                            <div class="small text-secondary">{{ $attendance->activity->title }} &middot; {{ $attendance->checked_in_at->format('d/m H:i') }}</div>
                        </div>
                        <x-status-badge type="warning">Pending</x-status-badge>
                    </div>
                @empty
                    <x-empty-state icon="bi-check2-all" title="Tidak ada presensi tertunda" description="Semua presensi sudah diverifikasi." />
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <h2 class="h6 mb-0">Kegiatan Terbaru</h2>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentActivities as $activity)
                    <div class="list-group-item py-3 px-3 d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold small text-dark">{{ $activity->title }}</div>
                            <div class="small text-secondary">
                                {{ $activity->activity_date->translatedFormat('d M Y') }} &middot; {{ $activity->location }}
                            </div>
                        </div>
                        <x-status-badge :type="$activity->status->badgeColor()">{{ $activity->status->label() }}</x-status-badge>
                    </div>
                @empty
                    <x-empty-state icon="bi-calendar-event" title="Belum ada kegiatan" description="Kegiatan organisasi akan muncul di sini." />
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
