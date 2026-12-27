@php
    $user = auth()->user();
    $unreadCount = $user ? $user->unreadAppNotifications()->count() : 0;
    $recentNotifications = $user ? $user->appNotifications()->latest()->take(5)->get() : collect();
    $initials = collect(explode(' ', trim($user->name ?? 'PK')))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — POIN KADER</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-ipnu-ippnu-nglarangan.webp') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="pk-app-shell">
    <!-- Desktop Sidebar -->
    <aside class="pk-sidebar d-none d-lg-flex">
        <div class="pk-sidebar-brand">
            <a href="{{ route($user->dashboardRouteName()) }}" class="text-decoration-none text-white d-flex align-items-center gap-2">
                <div class="d-flex align-items-center justify-content-center rounded-3 bg-white p-1 shadow-sm flex-shrink-0" style="width:44px;height:44px;">
                    <img src="{{ asset('images/logo-ipnu-ippnu-nglarangan.webp') }}" alt="Logo IPNU IPPNU Desa Nglarangan" class="w-100 h-100" style="object-fit:contain;">
                </div>
                <div>
                    <div class="fw-bold lh-sm" style="font-size:1.05rem;">POIN KADER</div>
                    <div class="small" style="color:#A7F3D0;font-size:0.72rem;">IPNU &amp; IPPNU Nglarangan</div>
                </div>
            </a>
        </div>

        <nav class="pk-sidebar-nav">
            @include('layouts.partials.sidebar-menu', ['user' => $user])
        </nav>

        <div class="pk-sidebar-footer">
            <div class="d-flex align-items-center justify-content-between">
                <span>Role Aktif</span>
                <span class="badge bg-white bg-opacity-10 border border-white border-opacity-25 text-white fw-semibold">{{ $user->role->label() }}</span>
            </div>
        </div>
    </aside>

    <!-- Mobile Sidebar Drawer -->
    <div class="offcanvas offcanvas-start offcanvas-pk d-lg-none" tabindex="-1" id="pkMobileSidebar" aria-labelledby="pkMobileSidebarLabel">
        <div class="offcanvas-header border-bottom border-white border-opacity-10">
            <div class="d-flex align-items-center gap-2" id="pkMobileSidebarLabel">
                <div class="d-flex align-items-center justify-content-center rounded-3 bg-white p-1 flex-shrink-0" style="width:38px;height:38px;">
                    <img src="{{ asset('images/logo-ipnu-ippnu-nglarangan.webp') }}" alt="Logo IPNU IPPNU Desa Nglarangan" class="w-100 h-100" style="object-fit:contain;">
                </div>
                <div>
                    <div class="fw-bold text-white lh-sm">POIN KADER</div>
                    <div class="small" style="color:#A7F3D0;font-size:0.72rem;">IPNU &amp; IPPNU Nglarangan</div>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup Menu"></button>
        </div>
        <div class="offcanvas-body p-2">
            @include('layouts.partials.sidebar-menu', ['user' => $user])
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="pk-main-wrapper">
        <header class="pk-topbar">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#pkMobileSidebar" aria-controls="pkMobileSidebar" aria-label="Buka Navigasi">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="h5 mb-0 text-truncate">@yield('page-title', 'Dashboard')</h1>
                    @hasSection('page-subtitle')
                        <div class="small text-secondary text-truncate">@yield('page-subtitle')</div>
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 gap-sm-3 flex-shrink-0">
                <!-- Notifications Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light border position-relative px-2 py-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
                        <i class="bi bi-bell fs-5 text-secondary"></i>
                        @if($unreadCount > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.68rem;">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm border p-0" style="width:320px;max-width:90vw;border-radius:12px;">
                        <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-semibold small text-dark">Notifikasi Terbaru</span>
                            @if($unreadCount > 0)
                                <span class="pk-badge pk-badge-emerald">{{ $unreadCount }} baru</span>
                            @endif
                        </div>
                        <div style="max-height:300px;overflow-y:auto;">
                            @forelse($recentNotifications as $notif)
                                <a href="{{ $notif->action_url ?? '#' }}" class="dropdown-item py-2 px-3 border-bottom text-wrap {{ $notif->read_at ? '' : 'bg-light' }}">
                                    <div class="fw-semibold small text-dark">{{ $notif->title }}</div>
                                    <div class="small text-secondary">{{ Str::limit($notif->message, 80) }}</div>
                                    <div class="text-muted" style="font-size:0.72rem;">{{ $notif->created_at->diffForHumans() }}</div>
                                </a>
                            @empty
                                <div class="p-3 text-center small text-secondary">Belum ada notifikasi.</div>
                            @endforelse
                        </div>
                        @if(Route::has('anggota.notifications.index') && $user->isAnggota())
                            <div class="p-2 text-center border-top">
                                <a href="{{ route('anggota.notifications.index') }}" class="small fw-semibold text-decoration-none" style="color:var(--pk-primary);">Lihat Semua Notifikasi</a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- User Menu -->
                <div class="dropdown">
                    <button class="btn btn-light border d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        @if($user->member?->photo_path)
                            <img src="{{ asset('storage/' . $user->member->photo_path) }}" alt="{{ $user->name }}" class="pk-avatar d-none d-md-inline-flex" style="width:32px;height:32px;">
                            <span class="pk-avatar d-md-none" style="width:32px;height:32px;font-size:0.78rem;">{{ $initials }}</span>
                        @else
                            <span class="pk-avatar" style="width:32px;height:32px;font-size:0.78rem;">{{ $initials }}</span>
                        @endif
                        <div class="text-start d-none d-md-block lh-sm">
                            <div class="fw-semibold small text-dark">{{ Str::limit($user->name, 20) }}</div>
                            <div class="text-secondary" style="font-size:0.72rem;">{{ $user->role->label() }}</div>
                        </div>
                        <i class="bi bi-chevron-down small text-secondary d-none d-md-inline"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="border-radius:12px;min-width:210px;">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold small text-dark">{{ $user->name }}</div>
                            <div class="small text-secondary">{{ '@' . $user->username }}</div>
                        </li>
                        @if($user->isAnggota() && Route::has('anggota.profile.edit'))
                            <li><a class="dropdown-item py-2" href="{{ route('anggota.profile.edit') }}"><i class="bi bi-person me-2"></i>Profil &amp; Password</a></li>
                        @elseif($user->isPengurus() && Route::has('pengurus.profile.edit'))
                            <li><a class="dropdown-item py-2" href="{{ route('pengurus.profile.edit') }}"><i class="bi bi-person me-2"></i>Profil &amp; Password</a></li>
                        @elseif($user->isAdminUtama() && Route::has('admin.profile.edit'))
                            <li><a class="dropdown-item py-2" href="{{ route('admin.profile.edit') }}"><i class="bi bi-person me-2"></i>Profil &amp; Password</a></li>
                        @endif
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="pk-content">
            @yield('content')
        </main>

        <footer class="px-4 py-3 border-top bg-white small text-secondary d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; {{ date('Y') }} <strong>POIN KADER</strong> — PR IPNU &amp; IPPNU Desa Nglarangan.</span>
            <span>Mencatat Aktivitas, Mengapresiasi Kontribusi.</span>
        </footer>
    </div>
</div>

<x-confirm-modal />
<x-alert-toast />
@stack('scripts')
</body>
</html>
