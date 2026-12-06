@extends('layouts.app')

@section('title', 'Manajemen Pengurus')
@section('page-title', 'Manajemen Akun Pengurus')
@section('page-subtitle', 'Khusus Admin Utama — Kelola akun pengurus operasional IPNU & IPPNU')

@section('content')
<x-data-table title="Daftar Akun Pengurus">
    <x-slot:actions>
        <a href="{{ route('admin.pengurus.create') }}" class="btn btn-emerald btn-sm">
            <i class="bi bi-person-plus-fill"></i> Tambah Pengurus
        </a>
    </x-slot:actions>

    <x-slot:filters>
        <form method="GET" action="{{ route('admin.pengurus.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small mb-1">Cari Nama / Username / Email</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari akun pengurus...">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-emerald btn-sm flex-fill"><i class="bi bi-search"></i> Filter</button>
                <a href="{{ route('admin.pengurus.index') }}" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </x-slot:filters>

    <thead>
        <tr>
            <th>Nama Pengurus</th>
            <th>Asal Organisasi / ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Login Terakhir</th>
            <th>Status</th>
            <th class="pk-col-actions">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($pengurusList as $item)
            <tr>
                <td class="fw-semibold text-dark pk-col-nowrap">{{ $item->name }}</td>
                <td class="pk-col-nowrap">
                    @if($item->member)
                        <span class="pk-badge pk-badge-{{ strtolower($item->member->organization->value) }}">
                            {{ $item->member->organization->value }}
                        </span>
                        <span class="small text-secondary ms-1 font-monospace">{{ $item->member->member_code }}</span>
                    @else
                        <span class="small text-secondary">-</span>
                    @endif
                </td>
                <td class="small pk-col-nowrap">{{ '@' . $item->username }}</td>
                <td class="small pk-col-nowrap">{{ $item->email }}</td>
                <td class="small pk-col-nowrap">{{ $item->last_login_at ? $item->last_login_at->diffForHumans() : 'Belum pernah' }}</td>
                <td class="pk-col-nowrap">
                    @if($item->is_active)
                        <x-status-badge type="success">Aktif</x-status-badge>
                    @else
                        <x-status-badge type="secondary">Nonaktif</x-status-badge>
                    @endif
                </td>
                <td class="pk-col-actions">
                    <div class="pk-action-group">
                        <a href="{{ route('admin.pengurus.edit', $item) }}" class="btn btn-sm btn-light border" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <button
                            type="button"
                            class="btn btn-sm {{ $item->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                            data-confirm-action="{{ route('admin.pengurus.toggle-status', $item) }}"
                            data-confirm-method="PATCH"
                            data-confirm-title="{{ $item->is_active ? 'Nonaktifkan Akun Pengurus' : 'Aktifkan Kembali Pengurus' }}"
                            data-confirm-message="Yakin ingin {{ $item->is_active ? 'menonaktifkan' : 'mengaktifkan kembali' }} akun Pengurus {{ $item->name }}?"
                            data-confirm-button="{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                            data-confirm-class="{{ $item->is_active ? 'btn-danger' : 'btn-emerald' }}"
                        >
                            <i class="bi {{ $item->is_active ? 'bi-person-slash' : 'bi-person-check' }}"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <x-empty-state icon="bi-person-badge" title="Belum ada akun pengurus" description="Klik Tambah Pengurus untuk memilih anggota yang akan dijadikan Pengurus." />
                </td>
            </tr>
        @endforelse
    </tbody>
    @if($pengurusList->hasPages())
        <x-slot:footer>{{ $pengurusList->links() }}</x-slot:footer>
    @endif
</x-data-table>
@endsection
