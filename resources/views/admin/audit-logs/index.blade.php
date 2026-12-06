@extends('layouts.app')

@section('title', 'Audit Log Sistem')
@section('page-title', 'Audit Log Sistem')
@section('page-subtitle', 'Catatan tindakan penting bersifat immutable — khusus Admin Utama')

@section('content')
<x-data-table title="Riwayat Jejak Audit POIN KADER">
    <x-slot:filters>
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Cari Aksi / Deskripsi</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Contoh: attendance.approved, point.adjusted...">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Role Aktor</label>
                <select name="actor_role" class="form-select form-select-sm">
                    <option value="">Semua Role</option>
                    <option value="admin_utama" @selected(request('actor_role') === 'admin_utama')>Admin Utama</option>
                    <option value="pengurus" @selected(request('actor_role') === 'pengurus')>Pengurus</option>
                    <option value="anggota" @selected(request('actor_role') === 'anggota')>Anggota</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-emerald btn-sm flex-fill">Filter</button>
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </x-slot:filters>

    <thead>
        <tr>
            <th>Waktu</th>
            <th>Aktor</th>
            <th>Kode Aksi</th>
            <th>Deskripsi</th>
            <th>IP Address</th>
        </tr>
    </thead>
    <tbody>
        @forelse($logs as $log)
            <tr>
                <td class="small pk-col-nowrap">{{ $log->created_at->translatedFormat('d M Y, H:i:s') }}</td>
                <td class="small pk-col-nowrap">
                    <div class="fw-semibold text-dark">{{ $log->actor?->name ?? 'Sistem' }}</div>
                    <div class="text-secondary">{{ $log->actor_role ?? '-' }}</div>
                </td>
                <td class="pk-col-nowrap"><code class="small">{{ $log->action }}</code></td>
                <td class="small pk-col-wrap">{{ $log->description }}</td>
                <td class="small text-secondary pk-col-nowrap">{{ $log->ip_address ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5"><x-empty-state icon="bi-shield-lock" title="Belum ada audit log" /></td></tr>
        @endforelse
    </tbody>
    @if($logs->hasPages())
        <x-slot:footer>{{ $logs->links() }}</x-slot:footer>
    @endif
</x-data-table>
@endsection
