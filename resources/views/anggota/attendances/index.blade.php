@extends('layouts.app')

@section('title', 'Riwayat Presensi Saya')
@section('page-title', 'Riwayat Presensi')
@section('page-subtitle', 'Pantau status verifikasi kehadiran Anda pada setiap kegiatan')

@section('content')
<x-data-table title="Riwayat Presensi {{ $member->full_name }}">
    <x-slot:actions>
        <a href="{{ route('anggota.scan.index') }}" class="btn btn-emerald btn-sm">
            <i class="bi bi-qr-code-scan"></i> Scan QR Baru
        </a>
    </x-slot:actions>

    <thead>
        <tr>
            <th>Kegiatan</th>
            <th>Waktu Presensi</th>
            <th>Metode &amp; Peran</th>
            <th>Status Verifikasi</th>
            <th>Keterangan</th>
        </tr>
    </thead>
    <tbody>
        @forelse($attendances as $att)
            <tr>
                <td class="pk-col-wrap">
                    <div class="fw-semibold text-dark">{{ $att->activity->title }}</div>
                    <div class="small text-secondary">{{ $att->activity->category->name }}</div>
                </td>
                <td class="small pk-col-nowrap">{{ $att->checked_in_at->translatedFormat('d M Y, H:i') }} WIB</td>
                <td class="small pk-col-nowrap">
                    <div>{{ $att->check_in_method === 'qr_scan' ? 'QR Code' : 'Kode Manual' }}</div>
                    <div class="text-secondary text-capitalize">Peran: {{ $att->participation_role }}</div>
                </td>
                <td class="pk-col-nowrap">
                    <x-status-badge :type="$att->status->badgeColor()">{{ $att->status->label() }}</x-status-badge>
                </td>
                <td class="small pk-col-wrap">
                    @if($att->status === \App\Enums\AttendanceStatus::Approved)
                        <span class="text-success">Disetujui oleh {{ $att->verifier?->name ?? 'Pengurus' }}</span>
                    @elseif($att->status === \App\Enums\AttendanceStatus::Rejected)
                        <span class="text-danger">Ditolak: {{ $att->rejection_reason }}</span>
                    @else
                        <span class="text-secondary">Menunggu pemeriksaan Pengurus</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state icon="bi-check2-square" title="Belum ada riwayat presensi" description="Lakukan scan QR Code saat menghadiri kegiatan IPNU & IPPNU." />
                </td>
            </tr>
        @endforelse
    </tbody>
    @if($attendances->hasPages())
        <x-slot:footer>{{ $attendances->links() }}</x-slot:footer>
    @endif
</x-data-table>
@endsection
