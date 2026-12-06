@extends('layouts.app')

@section('title', 'Dashboard Anggota')
@section('page-title', 'Dashboard Kader')
@section('page-subtitle', $activePeriod ? 'Periode Aktif: ' . $activePeriod->name : 'Ringkasan Aktivitas Kader Anda')

@section('content')
<!-- Profile Summary Hero Banner (Full-Width Seamless Gradient Blend) -->
<div class="pk-dashboard-hero d-flex align-items-center">
    <img src="{{ asset('images/dashboard-utama-poinkader.webp') }}" alt="" aria-hidden="true" class="pk-dashboard-hero-media">
    <div class="pk-dashboard-hero-content">
        <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
            @if($member?->photo_path)
                <img src="{{ asset('storage/' . $member->photo_path) }}" alt="{{ $user->name }}" class="pk-avatar border border-2 border-white shadow-sm" style="width:64px;height:64px;">
            @else
                <div class="pk-avatar border border-2 border-white shadow-sm" style="width:64px;height:64px;font-size:1.35rem;">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}
                </div>
            @endif
            <div>
                <h2 class="h4 mb-1">{{ $member->full_name ?? $user->name }}</h2>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if($member)
                        <span class="pk-badge pk-badge-{{ strtolower($member->organization->value) }}">
                            {{ $member->organization->value }} — {{ $member->organization->fullName() }}
                        </span>
                        @if($member->member_code)
                            <span class="small text-secondary">ID: {{ $member->member_code }}</span>
                        @endif
                    @endif
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(Route::has('anggota.scan.index'))
                <a href="{{ route('anggota.scan.index') }}" class="btn btn-emerald btn-sm">
                    <i class="bi bi-qr-code-scan"></i> Scan Presensi QR
                </a>
            @endif
            <a href="{{ route('anggota.profile.edit') }}" class="btn btn-outline-emerald btn-sm">
                <i class="bi bi-person-gear"></i> Kelola Profil
            </a>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Total Poin Saya"
            :value="number_format($totalPoints)"
            icon="bi-coin"
            variant="emerald"
            :subtitle="'Periode ini: ' . number_format($periodPoints) . ' pt'"
        />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Peringkat Leaderboard"
            :value="$leaderboardRank ? '#' . $leaderboardRank : '-'"
            icon="bi-trophy-fill"
            variant="warning"
            subtitle="Peringkat periode aktif"
        />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Kegiatan Diikuti"
            :value="number_format($activitiesJoined)"
            icon="bi-calendar2-check-fill"
            variant="info"
            subtitle="Kegiatan terverifikasi"
        />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Presensi Disetujui"
            :value="number_format($approvedAttendances)"
            icon="bi-check-circle-fill"
            variant="emerald"
            :subtitle="$badges->count() . ' badge diperoleh'"
        />
    </div>
</div>

<!-- Badges & Upcoming Activities -->
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <h3 class="h6 mb-0">Badge Apresiasi Diperoleh</h3>
                <span class="pk-badge pk-badge-emerald">{{ $badges->count() }} Badge</span>
            </div>
            <div class="pk-card-body">
                @forelse($badges as $badge)
                    <div class="d-flex align-items-center gap-3 p-2 rounded-3 border mb-2 bg-light bg-opacity-50">
                        <div class="pk-stat-icon pk-icon-{{ $badge->color === 'emerald' ? 'emerald' : 'warning' }}" style="width:40px;height:40px;font-size:1.1rem;">
                            <i class="bi {{ $badge->icon }}"></i>
                        </div>
                        <div>
                            <div class="fw-semibold small text-dark">{{ $badge->name }}</div>
                            <div class="text-secondary" style="font-size:0.78rem;">{{ $badge->description }}</div>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="bi-award" title="Belum ada badge" description="Ikuti kegiatan dan kumpulkan poin untuk membuka badge apresiasi." />
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <h3 class="h6 mb-0">Kegiatan Mendatang</h3>
            </div>
            <div class="list-group list-group-flush">
                @forelse($upcomingActivities as $activity)
                    <div class="list-group-item py-3 px-3 d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold small text-dark">{{ $activity->title }}</div>
                            <div class="small text-secondary">
                                <i class="bi bi-calendar3 me-1"></i>{{ $activity->activity_date->translatedFormat('d M Y') }}
                                &middot; {{ substr($activity->start_time, 0, 5) }} WIB
                                &middot; {{ $activity->location }}
                            </div>
                        </div>
                        <x-status-badge :type="$activity->status->badgeColor()">{{ $activity->status->label() }}</x-status-badge>
                    </div>
                @empty
                    <x-empty-state icon="bi-calendar-event" title="Belum ada kegiatan mendatang" description="Agenda IPNU & IPPNU yang sesuai organisasi Anda akan tampil di sini." />
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Recent History & Notifications -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <h3 class="h6 mb-0">Riwayat Presensi Terakhir</h3>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentAttendances as $att)
                    <div class="list-group-item py-3 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold small text-dark">{{ $att->activity->title }}</div>
                            <div class="small text-secondary">{{ $att->checked_in_at->translatedFormat('d M Y, H:i') }} WIB</div>
                        </div>
                        <x-status-badge :type="$att->status->badgeColor()">{{ $att->status->label() }}</x-status-badge>
                    </div>
                @empty
                    <x-empty-state icon="bi-clock-history" title="Belum ada riwayat presensi" description="Riwayat scan QR Anda akan muncul di sini." />
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <h3 class="h6 mb-0">Notifikasi Terbaru</h3>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentNotifications as $notif)
                    <div class="list-group-item py-3 px-3 {{ $notif->read_at ? '' : 'bg-light' }}">
                        <div class="fw-semibold small text-dark">{{ $notif->title }}</div>
                        <div class="small text-secondary">{{ $notif->message }}</div>
                        <div class="text-muted mt-1" style="font-size:0.74rem;">{{ $notif->created_at->diffForHumans() }}</div>
                    </div>
                @empty
                    <x-empty-state icon="bi-bell" title="Belum ada notifikasi" description="Pemberitahuan kegiatan, presensi, poin, dan badge akan tampil di sini." />
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
