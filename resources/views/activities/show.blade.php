@extends('layouts.app')

@section('title', $activity->title)
@section('page-title', $activity->title)
@section('page-subtitle', $activity->category->name . ' — ' . $activity->target_organization->label())

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="pk-card overflow-hidden">
            @if($activity->poster_path)
                <img src="{{ asset('storage/' . $activity->poster_path) }}" alt="Poster {{ $activity->title }}" class="w-100" style="max-height:280px;object-fit:cover;">
            @endif
            <div class="pk-card-body">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-status-badge :type="$activity->status->badgeColor()">{{ $activity->status->label() }}</x-status-badge>
                    <span class="pk-badge pk-badge-{{ $activity->target_organization->value === 'GABUNGAN' ? 'emerald' : strtolower($activity->target_organization->value) }}">
                        {{ $activity->target_organization->label() }}
                    </span>
                    @if($activity->pointRule)
                        <span class="pk-badge pk-badge-warning">+{{ $activity->pointRule->points }} Poin</span>
                    @endif
                </div>

                <p class="small text-secondary mb-3">{{ $activity->description ?: 'Tidak ada deskripsi tambahan.' }}</p>

                <div class="small d-grid gap-2 border-top pt-3">
                    <div><i class="bi bi-calendar3 me-2 text-success"></i><strong>Tanggal:</strong> {{ $activity->activity_date->translatedFormat('l, d F Y') }}</div>
                    <div><i class="bi bi-clock me-2 text-success"></i><strong>Waktu:</strong> {{ substr($activity->start_time, 0, 5) }} - {{ substr($activity->end_time, 0, 5) }} WIB</div>
                    <div><i class="bi bi-geo-alt me-2 text-success"></i><strong>Lokasi:</strong> {{ $activity->location }}</div>
                    <div><i class="bi bi-building me-2 text-success"></i><strong>Penyelenggara:</strong> {{ $activity->organizer }}</div>
                    <div><i class="bi bi-people me-2 text-success"></i><strong>Kapasitas:</strong> {{ $activity->capacity ? $activity->capacity . ' peserta' : 'Tidak dibatasi' }}</div>
                </div>

                <div class="d-flex gap-2 mt-4 flex-wrap">
                    <a href="{{ route($routePrefix . '.activities.edit', $activity) }}" class="btn btn-outline-emerald btn-sm">
                        <i class="bi bi-pencil"></i> Edit Kegiatan
                    </a>
                    @if(Route::has($routePrefix . '.qr-sessions.store'))
                        <a href="#sesi-qr" class="btn btn-emerald btn-sm">
                            <i class="bi bi-qr-code"></i> Kelola Sesi QR
                        </a>
                    @endif
                    <a href="{{ route($routePrefix . '.activities.index') }}" class="btn btn-light border btn-sm ms-auto">Kembali</a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7 d-flex flex-column gap-4 min-w-0">
        <!-- Bagian Sesi QR Presensi (aktif pada Fase 6) -->
        <div class="pk-card" id="sesi-qr">
            <div class="pk-card-header">
                <div>
                    <h2 class="h6 mb-0">Sesi Presensi QR Code</h2>
                    <div class="small text-secondary">Buka sesi QR berbatas waktu untuk presensi kader</div>
                </div>
            </div>
            <div class="pk-card-body">
                @if(Route::has($routePrefix . '.qr-sessions.store'))
                    <form method="POST" action="{{ route($routePrefix . '.qr-sessions.store', $activity) }}" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Nama Sesi</label>
                            <input type="text" name="title" value="Sesi Utama" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Masa Berlaku (Menit)</label>
                            <input type="number" name="duration_minutes" value="60" min="5" max="480" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-emerald btn-sm w-100">
                                <i class="bi bi-qr-code"></i> Buka Sesi QR
                            </button>
                        </div>
                    </form>
                @endif

                @forelse($activity->qrSessions as $session)
                    <div class="p-3 rounded-3 border mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2 {{ $session->isCurrentlyOpen() ? 'border-success bg-light' : '' }}">
                        <div>
                            <div class="fw-semibold small text-dark">{{ $session->title }}</div>
                            <div class="small text-secondary">
                                Berakhir: {{ $session->expires_at->translatedFormat('d M Y, H:i') }} WIB
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if($session->isCurrentlyOpen())
                                <x-status-badge type="success">Aktif</x-status-badge>
                                @if(Route::has($routePrefix . '.qr-sessions.show'))
                                    <a href="{{ route($routePrefix . '.qr-sessions.show', $session) }}" class="btn btn-sm btn-emerald">
                                        <i class="bi bi-display"></i> Tampilkan QR
                                    </a>
                                @endif
                            @elseif($session->status === 'closed')
                                <x-status-badge type="secondary">Ditutup</x-status-badge>
                            @else
                                <x-status-badge type="danger">Kedaluwarsa</x-status-badge>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="small text-secondary">Belum ada sesi presensi QR untuk kegiatan ini.</div>
                @endforelse
            </div>
        </div>

        <!-- Daftar Presensi Kegiatan -->
        <x-data-table title="Peserta Presensi ({{ $attendances->total() }})">
            <thead>
                <tr>
                    <th>Kader</th>
                    <th>Waktu</th>
                    <th>Metode</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $att)
                    <tr>
                        <td class="pk-col-nowrap">
                            <div class="fw-semibold small text-dark">{{ $att->member->full_name }}</div>
                            <span class="pk-badge pk-badge-{{ strtolower($att->member->organization->value) }}" style="font-size:0.68rem;">{{ $att->member->organization->value }}</span>
                        </td>
                        <td class="small pk-col-nowrap">{{ $att->checked_in_at->format('d/m/Y H:i') }}</td>
                        <td class="small pk-col-nowrap">{{ $att->check_in_method === 'qr_scan' ? 'QR Code' : 'Kode Manual' }}</td>
                        <td class="pk-col-nowrap"><x-status-badge :type="$att->status->badgeColor()">{{ $att->status->label() }}</x-status-badge></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-4 small">Belum ada kader yang melakukan presensi.</td></tr>
                @endforelse
            </tbody>
            @if($attendances->hasPages())
                <x-slot:footer>{{ $attendances->links() }}</x-slot:footer>
            @endif
        </x-data-table>
    </div>
</div>
@endsection
