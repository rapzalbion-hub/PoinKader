@php
    $navItem = function (string $routeName, string $icon, string $label, ?string $activePattern = null) {
        $exists = Route::has($routeName);
        $url = $exists ? route($routeName) : '#';
        $isActive = $exists && request()->routeIs($activePattern ?? $routeName);
        return compact('exists', 'url', 'isActive', 'icon', 'label');
    };
@endphp

@if($user->isAdminUtama())
    <div class="pk-nav-section">Utama</div>
    @foreach([
        $navItem('admin.dashboard', 'bi-grid-1x2-fill', 'Dashboard', 'admin.dashboard'),
        $navItem('admin.leaderboard.index', 'bi-trophy-fill', 'Leaderboard', 'admin.leaderboard.*'),
    ] as $item)
        @if($item['exists'])
            <a href="{{ $item['url'] }}" class="pk-nav-link {{ $item['isActive'] ? 'active' : '' }}">
                <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach

    <div class="pk-nav-section">Manajemen Pengguna</div>
    @foreach([
        $navItem('admin.members.index', 'bi-people-fill', 'Data Anggota', 'admin.members.*'),
        $navItem('admin.pengurus.index', 'bi-person-badge-fill', 'Akun Pengurus', 'admin.pengurus.*'),
    ] as $item)
        @if($item['exists'])
            <a href="{{ $item['url'] }}" class="pk-nav-link {{ $item['isActive'] ? 'active' : '' }}">
                <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach

    <div class="pk-nav-section">Kegiatan &amp; Presensi</div>
    @foreach([
        $navItem('admin.activities.index', 'bi-calendar-event-fill', 'Kegiatan', 'admin.activities.*'),
        $navItem('admin.categories.index', 'bi-tags-fill', 'Kategori Kegiatan', 'admin.categories.*'),
        $navItem('admin.attendances.index', 'bi-qr-code-scan', 'Verifikasi Presensi', 'admin.attendances.*'),
    ] as $item)
        @if($item['exists'])
            <a href="{{ $item['url'] }}" class="pk-nav-link {{ $item['isActive'] ? 'active' : '' }}">
                <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach

    <div class="pk-nav-section">Poin &amp; Apresiasi</div>
    @foreach([
        $navItem('admin.point-rules.index', 'bi-sliders', 'Aturan Poin', 'admin.point-rules.*'),
        $navItem('admin.points.index', 'bi-coin', 'Transaksi Poin', 'admin.points.*'),
        $navItem('admin.periods.index', 'bi-clock-history', 'Periode Kepengurusan', 'admin.periods.*'),
        $navItem('admin.badges.index', 'bi-award-fill', 'Badge & Penghargaan', 'admin.badges.*'),
    ] as $item)
        @if($item['exists'])
            <a href="{{ $item['url'] }}" class="pk-nav-link {{ $item['isActive'] ? 'active' : '' }}">
                <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach

    <div class="pk-nav-section">Sistem &amp; Laporan</div>
    @foreach([
        $navItem('admin.reports.index', 'bi-file-earmark-bar-graph-fill', 'Laporan & Ekspor', 'admin.reports.*'),
        $navItem('admin.audit-logs.index', 'bi-shield-lock-fill', 'Audit Log', 'admin.audit-logs.*'),
        $navItem('admin.settings.index', 'bi-gear-fill', 'Pengaturan Aplikasi', 'admin.settings.*'),
    ] as $item)
        @if($item['exists'])
            <a href="{{ $item['url'] }}" class="pk-nav-link {{ $item['isActive'] ? 'active' : '' }}">
                <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach

@elseif($user->isPengurus())
    <div class="pk-nav-section">Utama</div>
    @foreach([
        $navItem('pengurus.dashboard', 'bi-grid-1x2-fill', 'Dashboard', 'pengurus.dashboard'),
        $navItem('pengurus.leaderboard.index', 'bi-trophy-fill', 'Leaderboard', 'pengurus.leaderboard.*'),
    ] as $item)
        @if($item['exists'])
            <a href="{{ $item['url'] }}" class="pk-nav-link {{ $item['isActive'] ? 'active' : '' }}">
                <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach

    <div class="pk-nav-section">Operasional Organisasi</div>
    @foreach([
        $navItem('pengurus.members.index', 'bi-people-fill', 'Data Anggota', 'pengurus.members.*'),
        $navItem('pengurus.activities.index', 'bi-calendar-event-fill', 'Kegiatan', 'pengurus.activities.*'),
        $navItem('pengurus.attendances.index', 'bi-qr-code-scan', 'Verifikasi Presensi', 'pengurus.attendances.*'),
        $navItem('pengurus.points.index', 'bi-coin', 'Riwayat Poin', 'pengurus.points.*'),
        $navItem('pengurus.reports.index', 'bi-file-earmark-bar-graph-fill', 'Laporan Operasional', 'pengurus.reports.*'),
    ] as $item)
        @if($item['exists'])
            <a href="{{ $item['url'] }}" class="pk-nav-link {{ $item['isActive'] ? 'active' : '' }}">
                <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach

@elseif($user->isAnggota())
    <div class="pk-nav-section">Menu Kader</div>
    @foreach([
        $navItem('anggota.dashboard', 'bi-grid-1x2-fill', 'Dashboard', 'anggota.dashboard'),
        $navItem('anggota.scan.index', 'bi-qr-code-scan', 'Presensi QR Code', 'anggota.scan.*'),
        $navItem('anggota.activities.index', 'bi-calendar-event-fill', 'Kegiatan', 'anggota.activities.*'),
        $navItem('anggota.attendances.index', 'bi-check2-square', 'Riwayat Presensi', 'anggota.attendances.*'),
        $navItem('anggota.points.index', 'bi-coin', 'Riwayat Poin', 'anggota.points.*'),
        $navItem('anggota.leaderboard.index', 'bi-trophy-fill', 'Leaderboard', 'anggota.leaderboard.*'),
        $navItem('anggota.badges.index', 'bi-award-fill', 'Badge Saya', 'anggota.badges.*'),
        $navItem('anggota.notifications.index', 'bi-bell-fill', 'Notifikasi', 'anggota.notifications.*'),
        $navItem('anggota.profile.edit', 'bi-person-circle', 'Profil & Password', 'anggota.profile.*'),
    ] as $item)
        @if($item['exists'])
            <a href="{{ $item['url'] }}" class="pk-nav-link {{ $item['isActive'] ? 'active' : '' }}">
                <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach
@endif
