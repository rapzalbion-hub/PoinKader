@extends('layouts.app')

@section('title', 'Periode Kepengurusan')
@section('page-title', 'Periode Kepengurusan (2 Tahun)')
@section('page-subtitle', 'Kelola periode kepengurusan IPNU & IPPNU Desa Nglarangan tanpa menghapus riwayat periode lama')

@section('content')
<x-data-table title="Riwayat Periode Kepengurusan" subtitle="Periode lama tetap tersimpan agar histori leaderboard dapat ditelusuri kapan saja">
    <x-slot:actions>
        <button type="button" class="btn btn-emerald btn-sm" data-bs-toggle="modal" data-bs-target="#createPeriodModal">
            <i class="bi bi-plus-lg"></i> Tambah Periode
        </button>
    </x-slot:actions>

    <thead>
        <tr>
            <th>Nama Periode</th>
            <th>Rentang Tanggal</th>
            <th class="text-center">Data Tercatat</th>
            <th>Status</th>
            <th class="pk-col-actions">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($periods as $period)
            <tr>
                <td class="pk-col-wrap">
                    <div class="fw-semibold text-dark">{{ $period->name }}</div>
                    <div class="small text-secondary">{{ $period->description ?: '-' }}</div>
                </td>
                <td class="pk-col-nowrap small">
                    {{ $period->start_date->translatedFormat('d M Y') }} &ndash; {{ $period->end_date->translatedFormat('d M Y') }}
                </td>
                <td class="text-center pk-col-nowrap small">
                    <span class="pk-badge pk-badge-secondary">{{ $period->activities_count }} kegiatan</span>
                    <span class="pk-badge pk-badge-emerald ms-1">{{ $period->point_transactions_count }} tx poin</span>
                </td>
                <td class="pk-col-nowrap">
                    @if($period->is_active)
                        <x-status-badge type="success" icon="bi-check-circle-fill">Periode Aktif</x-status-badge>
                    @elseif($period->status === 'upcoming')
                        <x-status-badge type="info">Akan Datang</x-status-badge>
                    @else
                        <x-status-badge type="secondary">Arsip</x-status-badge>
                    @endif
                </td>
                <td class="pk-col-actions">
                    @if(! $period->is_active)
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-emerald"
                            data-confirm-action="{{ route('admin.periods.activate', $period) }}"
                            data-confirm-method="PATCH"
                            data-confirm-title="Aktifkan Periode Kepengurusan"
                            data-confirm-message="Aktifkan '{{ $period->name }}'? Periode aktif sebelumnya akan diarsipkan secara aman."
                            data-confirm-button="Aktifkan"
                            data-confirm-class="btn-emerald"
                        >
                            Aktifkan
                        </button>
                    @else
                        <span class="small text-success fw-semibold">Sedang Berjalan</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><x-empty-state icon="bi-clock-history" title="Belum ada periode" /></td></tr>
        @endforelse
    </tbody>
</x-data-table>

<!-- Modal Tambah Periode -->
<div class="modal fade" id="createPeriodModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:14px;">
            <form method="POST" action="{{ route('admin.periods.store') }}">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Tambah Periode Kepengurusan Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Periode <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="Contoh: Periode Kepengurusan 2028–2030" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" value="{{ old('start_date') }}" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Tanggal Berakhir <span class="text-danger">*</span></label>
                            <input type="date" name="end_date" value="{{ old('end_date') }}" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status Awal</label>
                        <select name="status" class="form-select">
                            <option value="upcoming">Akan Datang</option>
                            <option value="active">Langsung Aktifkan</option>
                            <option value="archived">Arsip</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Keterangan</label>
                        <textarea name="description" rows="2" class="form-control">{{ old('description') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-emerald"><i class="bi bi-check-lg"></i> Simpan Periode</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
