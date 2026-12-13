@extends('layouts.app')

@section('title', 'Manajemen Anggota')
@section('page-title', 'Manajemen Anggota')
@section('page-subtitle', 'Kelola data kader IPNU & IPPNU Desa Nglarangan')

@section('content')
<x-data-table title="Daftar Kader IPNU & IPPNU" subtitle="Pencarian nama/NIA, filter organisasi, dan status akun">
    <x-slot:actions>
        <a href="{{ route($routePrefix . '.members.create') }}" class="btn btn-emerald btn-sm">
            <i class="bi bi-person-plus-fill"></i> Tambah Anggota
        </a>
    </x-slot:actions>

    <x-slot:filters>
        <form method="GET" action="{{ route($routePrefix . '.members.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small mb-1">Cari Nama / ID / Username</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Ketik nama, NIA/NISN, username, atau email...">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Organisasi</label>
                <select name="organization" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="IPNU" @selected(request('organization') === 'IPNU')>IPNU</option>
                    <option value="IPPNU" @selected(request('organization') === 'IPPNU')>IPPNU</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Status Akun</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-emerald btn-sm flex-fill"><i class="bi bi-search"></i> Filter</button>
                <a href="{{ route($routePrefix . '.members.index') }}" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </x-slot:filters>

    <x-slot:mobileContent>
        <div class="pk-member-mobile-list">
            @forelse($members as $member)
                @php
                    $memberInitials = collect(explode(' ', trim($member->full_name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                    $isActive = $member->status === 'active' && $member->user->is_active;
                @endphp
                <article class="pk-member-mobile-card">
                    <div class="pk-member-mobile-identity">
                        @if($member->photo_path)
                            <img src="{{ asset('storage/' . $member->photo_path) }}" alt="Foto {{ $member->full_name }}" class="pk-member-mobile-avatar" width="48" height="48">
                        @else
                            <span class="pk-member-mobile-avatar pk-member-mobile-initials" aria-hidden="true">{{ $memberInitials }}</span>
                        @endif
                        <div class="pk-member-mobile-name-block">
                            <h3 class="pk-member-mobile-name">{{ $member->full_name }}</h3>
                            <a class="pk-member-mobile-email" href="mailto:{{ $member->user->email }}">{{ $member->user->email }}</a>
                        </div>
                    </div>

                    <div class="pk-member-mobile-identifiers">
                        <div>
                            <span class="pk-member-mobile-label">ID Anggota</span>
                            <span class="pk-member-mobile-value">{{ $member->member_code ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="pk-member-mobile-label">Username</span>
                            <span class="pk-member-mobile-value">{{ '@' . $member->user->username }}</span>
                        </div>
                    </div>

                    <div class="pk-member-mobile-summary">
                        <span class="pk-badge pk-badge-{{ strtolower($member->organization->value) }}">{{ $member->organization->value }}</span>
                        <span class="pk-member-mobile-points">{{ number_format((int) ($member->total_points ?? 0)) }} <small>pt</small></span>
                        <span class="pk-member-mobile-joined">Bergabung {{ $member->joined_at->translatedFormat('d M Y') }}</span>
                        @if($isActive)
                            <x-status-badge type="success" icon="bi-check-circle-fill">Aktif</x-status-badge>
                        @else
                            <x-status-badge type="secondary" icon="bi-slash-circle">Nonaktif</x-status-badge>
                        @endif
                    </div>

                    <div class="pk-member-mobile-actions">
                        <a href="{{ route($routePrefix . '.members.show', $member) }}" class="btn btn-sm btn-light border">
                            <i class="bi bi-eye" aria-hidden="true"></i> Detail
                        </a>
                        <a href="{{ route($routePrefix . '.members.edit', $member) }}" class="btn btn-sm btn-light border">
                            <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                        </a>
                        <button
                            type="button"
                            class="btn btn-sm {{ $member->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}"
                            data-confirm-action="{{ route($routePrefix . '.members.toggle-status', $member) }}"
                            data-confirm-method="PATCH"
                            data-confirm-title="{{ $member->status === 'active' ? 'Nonaktifkan Akun Anggota' : 'Aktifkan Kembali Anggota' }}"
                            data-confirm-message="Yakin ingin {{ $member->status === 'active' ? 'menonaktifkan' : 'mengaktifkan kembali' }} akun {{ $member->full_name }}? Data riwayat presensi dan poin tetap terjaga."
                            data-confirm-button="{{ $member->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}"
                            data-confirm-class="{{ $member->status === 'active' ? 'btn-danger' : 'btn-emerald' }}"
                        >
                            <i class="bi {{ $member->status === 'active' ? 'bi-person-slash' : 'bi-person-check' }}" aria-hidden="true"></i>
                            {{ $member->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </div>
                </article>
            @empty
                <x-empty-state icon="bi-people" title="Belum ada data anggota" description="Klik tombol Tambah Anggota untuk mendaftarkan kader IPNU atau IPPNU." />
            @endforelse
        </div>
    </x-slot:mobileContent>

    <thead>
        <tr>
            <th>Anggota</th>
            <th>ID / Username</th>
            <th>Organisasi</th>
            <th class="text-end">Total Poin</th>
            <th>Bergabung</th>
            <th>Status</th>
            <th class="pk-col-actions">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($members as $member)
            <tr>
                <td class="pk-col-nowrap">
                    <div class="d-flex align-items-center gap-2">
                        @if($member->photo_path)
                            <img src="{{ asset('storage/' . $member->photo_path) }}" alt="{{ $member->full_name }}" class="pk-avatar">
                        @else
                            <span class="pk-avatar">{{ mb_strtoupper(mb_substr($member->full_name, 0, 2)) }}</span>
                        @endif
                        <div>
                            <div class="fw-semibold text-dark">{{ $member->full_name }}</div>
                            <div class="small text-secondary">{{ $member->user->email }}</div>
                        </div>
                    </div>
                </td>
                <td class="pk-col-nowrap">
                    <div class="small fw-medium text-dark">{{ $member->member_code ?? '-' }}</div>
                    <div class="small text-secondary">{{ '@' . $member->user->username }}</div>
                </td>
                <td class="pk-col-nowrap">
                    <span class="pk-badge pk-badge-{{ strtolower($member->organization->value) }}">{{ $member->organization->value }}</span>
                </td>
                <td class="text-end pk-col-nowrap fw-bold" style="color:var(--pk-primary);">
                    {{ number_format((int) ($member->total_points ?? 0)) }} pt
                </td>
                <td class="small pk-col-nowrap">{{ $member->joined_at->translatedFormat('d M Y') }}</td>
                <td class="pk-col-nowrap">
                    @if($member->status === 'active' && $member->user->is_active)
                        <x-status-badge type="success" icon="bi-check-circle-fill">Aktif</x-status-badge>
                    @else
                        <x-status-badge type="secondary" icon="bi-slash-circle">Nonaktif</x-status-badge>
                    @endif
                </td>
                <td class="pk-col-actions">
                    <div class="pk-action-group">
                        <a href="{{ route($routePrefix . '.members.show', $member) }}" class="btn btn-sm btn-light border" title="Detail">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="{{ route($routePrefix . '.members.edit', $member) }}" class="btn btn-sm btn-light border" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <button
                            type="button"
                            class="btn btn-sm {{ $member->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}"
                            data-confirm-action="{{ route($routePrefix . '.members.toggle-status', $member) }}"
                            data-confirm-method="PATCH"
                            data-confirm-title="{{ $member->status === 'active' ? 'Nonaktifkan Akun Anggota' : 'Aktifkan Kembali Anggota' }}"
                            data-confirm-message="Yakin ingin {{ $member->status === 'active' ? 'menonaktifkan' : 'mengaktifkan kembali' }} akun {{ $member->full_name }}? Data riwayat presensi dan poin tetap terjaga."
                            data-confirm-button="{{ $member->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}"
                            data-confirm-class="{{ $member->status === 'active' ? 'btn-danger' : 'btn-emerald' }}"
                            title="{{ $member->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}"
                        >
                            <i class="bi {{ $member->status === 'active' ? 'bi-person-slash' : 'bi-person-check' }}"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <x-empty-state icon="bi-people" title="Belum ada data anggota" description="Klik tombol Tambah Anggota untuk mendaftarkan kader IPNU atau IPPNU." />
                </td>
            </tr>
        @endforelse
    </tbody>

    @if($members->hasPages())
        <x-slot:footer>
            {{ $members->links() }}
        </x-slot:footer>
    @endif
</x-data-table>
@endsection
