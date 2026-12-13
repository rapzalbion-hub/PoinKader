@extends('layouts.app')

@section('title', 'Verifikasi Presensi')
@section('page-title', 'Dashboard Verifikasi Presensi')
@section('page-subtitle', 'Verifikasi kehadiran fisik kader sebelum poin diberikan ke ledger')

@section('content')
<!-- Status Tabs -->
<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach([
        'pending' => ['label' => 'Menunggu Verifikasi', 'count' => $counts['pending'], 'color' => 'warning'],
        'approved' => ['label' => 'Disetujui', 'count' => $counts['approved'], 'color' => 'success'],
        'rejected' => ['label' => 'Ditolak', 'count' => $counts['rejected'], 'color' => 'danger'],
        'all' => ['label' => 'Semua Presensi', 'count' => $counts['all'], 'color' => 'secondary'],
    ] as $key => $tab)
        <a href="{{ route($routePrefix . '.attendances.index', array_merge(request()->except('page'), ['status' => $key])) }}"
           class="btn btn-sm {{ $statusFilter === $key ? 'btn-emerald' : 'btn-light border' }}">
            <span>{{ $tab['label'] }}</span>
            <span class="badge {{ $statusFilter === $key ? 'bg-white text-dark' : 'bg-secondary text-white' }} ms-1">{{ $tab['count'] }}</span>
        </a>
    @endforeach
</div>

<x-data-table title="Daftar Presensi Kader" subtitle="Setujui kehadiran yang valid atau tolak dengan alasan jelas">
    <x-slot:filters>
        <form method="GET" action="{{ route($routePrefix . '.attendances.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <div class="col-md-5">
                <label class="form-label small mb-1">Filter Kegiatan</label>
                <select name="activity_id" class="form-select form-select-sm">
                    <option value="">Semua Kegiatan</option>
                    @foreach($activities as $act)
                        <option value="{{ $act->id }}" @selected((string) request('activity_id') === (string) $act->id)>
                            {{ $act->title }} ({{ $act->activity_date->format('d/m/Y') }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Organisasi</label>
                <select name="organization" class="form-select form-select-sm">
                    <option value="">IPNU &amp; IPPNU</option>
                    <option value="IPNU" @selected(request('organization') === 'IPNU')>IPNU</option>
                    <option value="IPPNU" @selected(request('organization') === 'IPPNU')>IPPNU</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-emerald btn-sm flex-fill"><i class="bi bi-funnel"></i> Terapkan</button>
                <a href="{{ route($routePrefix . '.attendances.index', ['status' => $statusFilter]) }}" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </x-slot:filters>

    <x-slot:mobileContent>
        <div class="pk-mobile-record-list">
            @forelse($attendances as $att)
                @php
                    $memberInitials = collect(explode(' ', trim($att->member->full_name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp
                <article class="pk-mobile-record-card pk-attendance-mobile-card">
                    <div class="pk-attendance-mobile-heading">
                        <div class="pk-attendance-mobile-member">
                            <span class="pk-attendance-mobile-avatar" aria-hidden="true">{{ $memberInitials }}</span>
                            <div class="min-w-0">
                                <h3 class="pk-attendance-mobile-name">{{ $att->member->full_name }}</h3>
                                <span class="pk-badge pk-badge-{{ strtolower($att->member->organization->value) }}">{{ $att->member->organization->value }}</span>
                            </div>
                        </div>
                        <x-status-badge :type="$att->status->badgeColor()">{{ $att->status->label() }}</x-status-badge>
                    </div>

                    <div class="pk-attendance-mobile-activity">
                        <div class="pk-mobile-record-label">{{ $att->activity->title }}</div>
                        <div class="small text-secondary">Sesi: {{ $att->qrSession->title }}</div>
                    </div>

                    <div class="pk-attendance-mobile-details">
                        <div>
                            <span class="pk-mobile-record-label">Waktu hadir</span>
                            <span>{{ $att->checked_in_at->translatedFormat('d M Y, H:i') }} WIB</span>
                        </div>
                        <div>
                            <span class="pk-mobile-record-label">Metode</span>
                            <span>{{ $att->check_in_method === 'qr_scan' ? 'Scan QR Code' : 'Kode Manual' }}</span>
                        </div>
                    </div>

                    @if($att->verifier)
                        <div class="pk-attendance-mobile-verifier">
                            Diverifikasi {{ $att->verified_at?->format('d/m/Y H:i') }} oleh {{ $att->verifier->name }}
                        </div>
                    @endif
                    @if($att->rejection_reason)
                        <div class="pk-attendance-mobile-rejection">
                            <strong>Alasan penolakan:</strong> {{ $att->rejection_reason }}
                        </div>
                    @endif

                    <div class="pk-mobile-record-actions pk-attendance-mobile-actions">
                        @if($att->status === \App\Enums\AttendanceStatus::Pending)
                            <form method="POST" action="{{ route($routePrefix . '.attendances.approve', $att) }}" class="pk-attendance-mobile-approve-form">
                                @csrf
                                @method('PATCH')
                                <label for="participation_role_{{ $att->id }}" class="pk-mobile-record-label">Peran peserta</label>
                                <select id="participation_role_{{ $att->id }}" name="participation_role" class="form-select form-select-sm" aria-label="Peran peserta">
                                    <option value="peserta" @selected($att->participation_role === 'peserta')>Peserta</option>
                                    <option value="panitia" @selected($att->participation_role === 'panitia')>Panitia</option>
                                    <option value="pemateri" @selected($att->participation_role === 'pemateri')>Pemateri</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-emerald">
                                    <i class="bi bi-check-lg" aria-hidden="true"></i> Setujui
                                </button>
                            </form>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-danger"
                                data-bs-toggle="modal"
                                data-bs-target="#rejectAttendanceModal"
                                data-reject-url="{{ route($routePrefix . '.attendances.reject', $att) }}"
                                data-member-name="{{ $att->member->full_name }}"
                            >
                                <i class="bi bi-x-lg" aria-hidden="true"></i> Tolak
                            </button>
                        @elseif($att->status === \App\Enums\AttendanceStatus::Rejected)
                            <form method="POST" action="{{ route($routePrefix . '.attendances.approve', $att) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-emerald">Setujui Ulang</button>
                            </form>
                        @else
                            <span class="small text-secondary">Peran: {{ $att->participation_role }}</span>
                        @endif
                    </div>
                </article>
            @empty
                <x-empty-state icon="bi-check2-square" title="Tidak ada data presensi" description="Belum ada data presensi pada filter ini." />
            @endforelse
        </div>
    </x-slot:mobileContent>

    <thead>
        <tr>
            <th>Kader</th>
            <th>Kegiatan</th>
            <th>Waktu &amp; Metode</th>
            <th>Status &amp; Verifikator</th>
            <th class="pk-col-actions">Tindakan Verifikasi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($attendances as $att)
            <tr>
                <td class="pk-col-nowrap">
                    <div class="fw-semibold text-dark">{{ $att->member->full_name }}</div>
                    <span class="pk-badge pk-badge-{{ strtolower($att->member->organization->value) }}" style="font-size:0.7rem;">
                        {{ $att->member->organization->value }}
                    </span>
                </td>
                <td class="pk-col-wrap">
                    <div class="fw-medium text-dark small">{{ $att->activity->title }}</div>
                    <div class="text-secondary" style="font-size:0.76rem;">Sesi: {{ $att->qrSession->title }}</div>
                </td>
                <td class="small pk-col-nowrap">
                    <div>{{ $att->checked_in_at->translatedFormat('d M Y, H:i') }} WIB</div>
                    <div class="text-secondary">{{ $att->check_in_method === 'qr_scan' ? 'Scan QR Code' : 'Kode Manual' }}</div>
                </td>
                <td class="pk-col-wrap">
                    <x-status-badge :type="$att->status->badgeColor()">{{ $att->status->label() }}</x-status-badge>
                    @if($att->verifier)
                        <div class="text-secondary mt-1" style="font-size:0.74rem;">
                            Oleh {{ $att->verifier->name }} &middot; {{ $att->verified_at?->format('d/m H:i') }}
                        </div>
                    @endif
                    @if($att->rejection_reason)
                        <div class="text-danger mt-1" style="font-size:0.76rem;">Alasan: {{ $att->rejection_reason }}</div>
                    @endif
                </td>
                <td class="pk-col-actions">
                    @if($att->status === \App\Enums\AttendanceStatus::Pending)
                        <div class="pk-action-group">
                            <form method="POST" action="{{ route($routePrefix . '.attendances.approve', $att) }}" class="d-inline-flex align-items-center gap-1">
                                @csrf
                                @method('PATCH')
                                <select name="participation_role" class="form-select form-select-sm" style="width:105px;" aria-label="Peran peserta">
                                    <option value="peserta" @selected($att->participation_role === 'peserta')>Peserta</option>
                                    <option value="panitia" @selected($att->participation_role === 'panitia')>Panitia</option>
                                    <option value="pemateri" @selected($att->participation_role === 'pemateri')>Pemateri</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-emerald">
                                    <i class="bi bi-check-lg"></i> Setujui
                                </button>
                            </form>

                            <button
                                type="button"
                                class="btn btn-sm btn-outline-danger"
                                data-bs-toggle="modal"
                                data-bs-target="#rejectAttendanceModal"
                                data-reject-url="{{ route($routePrefix . '.attendances.reject', $att) }}"
                                data-member-name="{{ $att->member->full_name }}"
                            >
                                <i class="bi bi-x-lg"></i> Tolak
                            </button>
                        </div>
                    @elseif($att->status === \App\Enums\AttendanceStatus::Rejected)
                        <form method="POST" action="{{ route($routePrefix . '.attendances.approve', $att) }}" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-emerald">Setujui Ulang</button>
                        </form>
                    @else
                        <span class="small text-secondary text-capitalize">Peran: {{ $att->participation_role }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state icon="bi-check2-square" title="Tidak ada data presensi" description="Belum ada data presensi pada filter ini." />
                </td>
            </tr>
        @endforelse
    </tbody>
    @if($attendances->hasPages())
        <x-slot:footer>{{ $attendances->links() }}</x-slot:footer>
    @endif
</x-data-table>

<!-- Modal Tolak Presensi (Wajib Alasan) -->
<div class="modal fade" id="rejectAttendanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:14px;">
            <form method="POST" id="rejectAttendanceForm" action="">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Tolak Presensi Kader</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary mb-3">
                        Anda akan menolak presensi milik <strong id="rejectMemberName" class="text-dark"></strong>. Tidak ada poin yang akan diberikan.
                    </p>
                    <label for="rejection_reason" class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="3" class="form-control" required minlength="3" placeholder="Contoh: Kader tidak terlihat hadir secara fisik di lokasi kegiatan."></textarea>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle"></i> Tolak Presensi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('rejectAttendanceModal');
    if (!modalEl) return;
    modalEl.addEventListener('show.bs.modal', (event) => {
        const btn = event.relatedTarget;
        if (!btn) return;
        document.getElementById('rejectAttendanceForm').setAttribute('action', btn.getAttribute('data-reject-url'));
        document.getElementById('rejectMemberName').textContent = btn.getAttribute('data-member-name');
        document.getElementById('rejection_reason').value = '';
    });
});
</script>
@endpush
