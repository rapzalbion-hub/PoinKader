@extends('layouts.app')

@section('title', 'Sesi Presensi QR — ' . $qrSession->activity->title)
@section('page-title', 'Layar Presensi QR Code')
@section('page-subtitle', $qrSession->activity->title . ' — ' . $qrSession->title)

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="pk-card p-4 text-center">
            <div class="d-flex justify-content-between align-items-center mb-3">
                @if($qrSession->isCurrentlyOpen())
                    <x-status-badge type="success" icon="bi-broadcast">Sesi Aktif</x-status-badge>
                @elseif($qrSession->status === 'closed')
                    <x-status-badge type="secondary" icon="bi-lock-fill">Sesi Ditutup</x-status-badge>
                @else
                    <x-status-badge type="danger" icon="bi-clock-history">Kedaluwarsa</x-status-badge>
                @endif
                <span class="small text-secondary" id="pkQrCountdown" data-expires="{{ $qrSession->expires_at->toIso8601String() }}">
                    Berakhir {{ $qrSession->expires_at->format('H:i') }} WIB
                </span>
            </div>

            @if($qrSession->isCurrentlyOpen() && $qrSvg)
                <div class="p-3 bg-white border rounded-4 d-inline-block mb-3 shadow-sm">
                    {!! $qrSvg !!}
                </div>

                @if($manualCode)
                    <div class="p-3 rounded-3 mb-3" style="background:var(--pk-light-green);">
                        <div class="small text-secondary mb-1">Kode Presensi Manual (Alternatif)</div>
                        <div class="fs-4 fw-bold font-monospace" style="color:var(--pk-primary-dark);letter-spacing:0.12em;">
                            {{ $manualCode }}
                        </div>
                    </div>
                @endif

                <p class="small text-secondary mb-3">
                    Minta kader login ke <strong>POIN KADER</strong> lalu pindai QR Code ini melalui kamera HP atau masukkan kode manual di atas.
                    Semua presensi masuk berstatus <strong>Pending</strong> sampai diverifikasi Pengurus.
                </p>

                <button
                    type="button"
                    class="btn btn-outline-danger w-100"
                    data-confirm-action="{{ route($routePrefix . '.qr-sessions.close', $qrSession) }}"
                    data-confirm-method="PATCH"
                    data-confirm-title="Tutup Sesi Presensi QR"
                    data-confirm-message="Setelah ditutup, QR Code dan kode manual tidak dapat digunakan lagi oleh kader."
                    data-confirm-button="Tutup Sesi"
                    data-confirm-class="btn-danger"
                >
                    <i class="bi bi-stop-circle-fill"></i> Tutup Sesi QR Sekarang
                </button>
            @else
                <div class="py-5">
                    <i class="bi bi-qr-code fs-1 text-secondary d-block mb-2"></i>
                    <div class="fw-semibold text-dark">QR Code Tidak Aktif</div>
                    <p class="small text-secondary mb-0">Sesi presensi ini sudah ditutup atau melewati waktu kedaluwarsa.</p>
                </div>
            @endif

            <div class="d-flex gap-2 mt-3">
                <a href="{{ route($routePrefix . '.activities.show', $qrSession->activity) }}" class="btn btn-light border btn-sm flex-fill">
                    <i class="bi bi-arrow-left"></i> Kegiatan
                </a>
                <a href="{{ route($routePrefix . '.attendances.index', ['activity_id' => $qrSession->activity_id, 'status' => 'pending']) }}" class="btn btn-emerald btn-sm flex-fill">
                    <i class="bi bi-check2-square"></i> Verifikasi Presensi
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <x-data-table title="Peserta Masuk Sesi Ini ({{ $qrSession->attendances->count() }})" subtitle="Refresh halaman untuk melihat presensi terbaru">
            <x-slot:actions>
                <a href="{{ request()->fullUrl() }}" class="btn btn-light border btn-sm">
                    <i class="bi bi-arrow-clockwise"></i> Muat Ulang
                </a>
            </x-slot:actions>

            <thead>
                <tr>
                    <th>Kader</th>
                    <th>Organisasi</th>
                    <th>Waktu</th>
                    <th>Metode</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($qrSession->attendances->sortByDesc('checked_in_at') as $att)
                    <tr>
                        <td class="fw-semibold text-dark pk-col-nowrap">{{ $att->member->full_name }}</td>
                        <td class="pk-col-nowrap"><span class="pk-badge pk-badge-{{ strtolower($att->member->organization->value) }}">{{ $att->member->organization->value }}</span></td>
                        <td class="small pk-col-nowrap">{{ $att->checked_in_at->format('H:i:s') }} WIB</td>
                        <td class="small pk-col-nowrap">{{ $att->check_in_method === 'qr_scan' ? 'QR Code' : 'Manual' }}</td>
                        <td class="pk-col-nowrap"><x-status-badge :type="$att->status->badgeColor()">{{ $att->status->label() }}</x-status-badge></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state icon="bi-qr-code-scan" title="Belum ada kader yang scan" description="Peserta yang melakukan presensi akan muncul di daftar ini." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-data-table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('pkQrCountdown');
    if (!el) return;
    const expiresAt = new Date(el.dataset.expires).getTime();

    const tick = () => {
        const diff = expiresAt - Date.now();
        if (diff <= 0) {
            el.textContent = 'Waktu habis (Kedaluwarsa)';
            el.classList.add('text-danger', 'fw-semibold');
            return;
        }
        const mins = Math.floor(diff / 60000);
        const secs = Math.floor((diff % 60000) / 1000);
        el.textContent = `Sisa waktu: ${mins}m ${String(secs).padStart(2, '0')}d`;
    };
    tick();
    setInterval(tick, 1000);
});
</script>
@endpush
