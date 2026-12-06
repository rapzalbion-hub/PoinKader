@extends('layouts.app')

@section('title', $activity->title)
@section('page-title', $activity->title)
@section('page-subtitle', $activity->category->name . ' — ' . $activity->target_organization->label())

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="pk-card overflow-hidden">
            @if($activity->poster_path)
                <img src="{{ asset('storage/' . $activity->poster_path) }}" alt="{{ $activity->title }}" class="w-100" style="max-height:340px;object-fit:cover;">
            @endif
            <div class="pk-card-body">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-status-badge :type="$activity->status->badgeColor()">{{ $activity->status->label() }}</x-status-badge>
                    <span class="pk-badge pk-badge-emerald">{{ $activity->target_organization->label() }}</span>
                    @if($activity->pointRule)
                        <span class="pk-badge pk-badge-warning">+{{ $activity->pointRule->points }} Poin</span>
                    @endif
                </div>

                <h2 class="h5 mb-2">{{ $activity->title }}</h2>
                <p class="text-secondary mb-4" style="white-space:pre-line;">{{ $activity->description ?: 'Tidak ada deskripsi tambahan.' }}</p>

                <div class="row g-3 small border-top pt-3">
                    <div class="col-sm-6"><i class="bi bi-calendar3 me-2 text-success"></i><strong>Tanggal:</strong> {{ $activity->activity_date->translatedFormat('l, d F Y') }}</div>
                    <div class="col-sm-6"><i class="bi bi-clock me-2 text-success"></i><strong>Waktu:</strong> {{ substr($activity->start_time, 0, 5) }} - {{ substr($activity->end_time, 0, 5) }} WIB</div>
                    <div class="col-sm-6"><i class="bi bi-geo-alt me-2 text-success"></i><strong>Lokasi:</strong> {{ $activity->location }}</div>
                    <div class="col-sm-6"><i class="bi bi-building me-2 text-success"></i><strong>Penyelenggara:</strong> {{ $activity->organizer }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="pk-card p-4">
            <h3 class="h6 mb-3">Status Presensi Anda</h3>

            @if($myAttendance)
                <div class="p-3 rounded-3 border bg-light mb-3">
                    <div class="mb-2">
                        <x-status-badge :type="$myAttendance->status->badgeColor()">{{ $myAttendance->status->label() }}</x-status-badge>
                    </div>
                    <div class="small text-secondary">
                        Tercatat pada {{ $myAttendance->checked_in_at->translatedFormat('d M Y, H:i') }} WIB.
                    </div>
                    @if($myAttendance->rejection_reason)
                        <div class="small text-danger mt-2">
                            <strong>Alasan Penolakan:</strong> {{ $myAttendance->rejection_reason }}
                        </div>
                    @endif
                </div>
            @elseif($hasOpenQrSession && Route::has('anggota.scan.index'))
                <p class="small text-secondary mb-3">Sesi presensi QR Code sedang dibuka! Silakan pindai QR Code atau masukkan kode manual dari Pengurus.</p>
                <a href="{{ route('anggota.scan.index') }}" class="btn btn-emerald w-100 mb-2">
                    <i class="bi bi-qr-code-scan"></i> Lakukan Presensi QR
                </a>
            @else
                <p class="small text-secondary mb-3">Belum ada sesi presensi aktif saat ini. Presensi dibuka oleh Pengurus saat kegiatan berlangsung.</p>
            @endif

            <a href="{{ route('anggota.activities.index') }}" class="btn btn-light border w-100">
                <i class="bi bi-arrow-left"></i> Kembali ke Daftar Kegiatan
            </a>
        </div>
    </div>
</div>
@endsection
