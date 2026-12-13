@extends('layouts.app')

@section('title', 'Manajemen Kegiatan')
@section('page-title', 'Manajemen Kegiatan')
@section('page-subtitle', 'Agenda khusus IPNU, khusus IPPNU, dan gabungan Desa Nglarangan')

@section('content')
<x-data-table title="Daftar Kegiatan Organisasi">
    <x-slot:actions>
        <a href="{{ route($routePrefix . '.activities.create') }}" class="btn btn-emerald btn-sm">
            <i class="bi bi-calendar-plus-fill"></i> Buat Kegiatan
        </a>
    </x-slot:actions>

    <x-slot:filters>
        <form method="GET" action="{{ route($routePrefix . '.activities.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Cari Kegiatan</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Nama kegiatan / lokasi...">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Kategori</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Target</label>
                <select name="target_organization" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="IPNU" @selected(request('target_organization') === 'IPNU')>IPNU</option>
                    <option value="IPPNU" @selected(request('target_organization') === 'IPPNU')>IPPNU</option>
                    <option value="GABUNGAN" @selected(request('target_organization') === 'GABUNGAN')>Gabungan</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach(\App\Enums\ActivityStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-emerald btn-sm flex-fill"><i class="bi bi-search"></i> Filter</button>
                <a href="{{ route($routePrefix . '.activities.index') }}" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </x-slot:filters>

    <x-slot:mobileContent>
        <div class="pk-mobile-record-list">
            @forelse($activities as $activity)
                <article class="pk-mobile-record-card pk-activity-mobile-card">
                    <div class="pk-activity-mobile-heading">
                        <div class="min-w-0">
                            <div class="pk-activity-mobile-category">{{ $activity->category->name }}</div>
                            <h3 class="pk-activity-mobile-title">{{ $activity->title }}</h3>
                            <div class="pk-activity-mobile-location">
                                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                                {{ $activity->location }}
                            </div>
                        </div>
                        <x-status-badge :type="$activity->status->badgeColor()">{{ $activity->status->label() }}</x-status-badge>
                    </div>

                    <div class="pk-activity-mobile-details">
                        <div>
                            <span class="pk-mobile-record-label">Jadwal</span>
                            <span>{{ $activity->activity_date->translatedFormat('d M Y') }}</span>
                            <span class="text-secondary">{{ substr($activity->start_time, 0, 5) }}–{{ substr($activity->end_time, 0, 5) }} WIB</span>
                        </div>
                        <div>
                            <span class="pk-mobile-record-label">Target</span>
                            <span class="pk-badge pk-badge-{{ $activity->target_organization->value === 'GABUNGAN' ? 'emerald' : strtolower($activity->target_organization->value) }}">
                                {{ $activity->target_organization->label() }}
                            </span>
                        </div>
                        <div>
                            <span class="pk-mobile-record-label">Presensi</span>
                            <strong>{{ $activity->attendances_count }}</strong>
                        </div>
                    </div>

                    <div class="pk-mobile-record-actions">
                        <a href="{{ route($routePrefix . '.activities.show', $activity) }}" class="btn btn-sm btn-light border">
                            <i class="bi bi-eye" aria-hidden="true"></i> Detail &amp; QR
                        </a>
                        <a href="{{ route($routePrefix . '.activities.edit', $activity) }}" class="btn btn-sm btn-light border">
                            <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                        </a>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger"
                            data-confirm-action="{{ route($routePrefix . '.activities.destroy', $activity) }}"
                            data-confirm-method="DELETE"
                            data-confirm-title="Arsipkan / Hapus Kegiatan"
                            data-confirm-message="Kegiatan '{{ $activity->title }}' akan dihapus jika belum memiliki riwayat, atau diarsipkan secara aman jika sudah memiliki riwayat presensi/poin."
                            data-confirm-button="Lanjutkan"
                            data-confirm-class="btn-danger"
                        >
                            <i class="bi bi-archive" aria-hidden="true"></i> Arsipkan
                        </button>
                    </div>
                </article>
            @empty
                <x-empty-state icon="bi-calendar-event" title="Belum ada kegiatan" description="Klik Buat Kegiatan untuk menjadwalkan agenda IPNU, IPPNU, atau gabungan." />
            @endforelse
        </div>
    </x-slot:mobileContent>

    <thead>
        <tr>
            <th>Kegiatan</th>
            <th>Kategori</th>
            <th>Tanggal &amp; Waktu</th>
            <th>Target</th>
            <th class="text-center">Presensi</th>
            <th>Status</th>
            <th class="pk-col-actions">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($activities as $activity)
            <tr>
                <td class="pk-col-wrap">
                    <div class="fw-semibold text-dark">{{ $activity->title }}</div>
                    <div class="small text-secondary"><i class="bi bi-geo-alt me-1"></i>{{ $activity->location }}</div>
                </td>
                <td class="small pk-col-nowrap">{{ $activity->category->name }}</td>
                <td class="small pk-col-nowrap">
                    <div class="fw-medium text-dark">{{ $activity->activity_date->translatedFormat('d M Y') }}</div>
                    <div class="text-secondary">{{ substr($activity->start_time, 0, 5) }} - {{ substr($activity->end_time, 0, 5) }} WIB</div>
                </td>
                <td class="pk-col-nowrap">
                    <span class="pk-badge pk-badge-{{ $activity->target_organization->value === 'GABUNGAN' ? 'emerald' : strtolower($activity->target_organization->value) }}">
                        {{ $activity->target_organization->label() }}
                    </span>
                </td>
                <td class="text-center small fw-semibold pk-col-nowrap">{{ $activity->attendances_count }}</td>
                <td class="pk-col-nowrap">
                    <x-status-badge :type="$activity->status->badgeColor()">{{ $activity->status->label() }}</x-status-badge>
                </td>
                <td class="pk-col-actions">
                    <div class="pk-action-group">
                        <a href="{{ route($routePrefix . '.activities.show', $activity) }}" class="btn btn-sm btn-light border" title="Detail & Sesi QR">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="{{ route($routePrefix . '.activities.edit', $activity) }}" class="btn btn-sm btn-light border" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger"
                            data-confirm-action="{{ route($routePrefix . '.activities.destroy', $activity) }}"
                            data-confirm-method="DELETE"
                            data-confirm-title="Arsipkan / Hapus Kegiatan"
                            data-confirm-message="Kegiatan '{{ $activity->title }}' akan dihapus jika belum memiliki riwayat, atau diarsipkan secara aman jika sudah memiliki riwayat presensi/poin."
                            data-confirm-button="Lanjutkan"
                            data-confirm-class="btn-danger"
                            title="Arsip / Hapus"
                        >
                            <i class="bi bi-archive"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <x-empty-state icon="bi-calendar-event" title="Belum ada kegiatan" description="Klik Buat Kegiatan untuk menjadwalkan agenda IPNU, IPPNU, atau gabungan." />
                </td>
            </tr>
        @endforelse
    </tbody>
    @if($activities->hasPages())
        <x-slot:footer>{{ $activities->links() }}</x-slot:footer>
    @endif
</x-data-table>
@endsection
