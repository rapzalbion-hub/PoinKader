@extends('layouts.app')

@section('title', 'Badge Saya')
@section('page-title', 'Badge & Penghargaan Saya')
@section('page-subtitle', 'Apresiasi atas keaktifan dan kontribusi Anda di IPNU & IPPNU Desa Nglarangan')

@section('content')
<h2 class="h6 mb-3">Badge yang Telah Diperoleh ({{ $earnedBadges->count() }})</h2>
<div class="row g-3 mb-4">
    @forelse($earnedBadges as $badge)
        <div class="col-md-6 col-lg-4">
            <div class="pk-card p-4 h-100 border-success">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="pk-stat-icon pk-icon-emerald"><i class="bi {{ $badge->icon }}"></i></div>
                    <div>
                        <div class="fw-bold text-dark">{{ $badge->name }}</div>
                        <div class="small text-success">Diperoleh {{ \Carbon\Carbon::parse($badge->pivot->awarded_at)->translatedFormat('d M Y') }}</div>
                    </div>
                </div>
                <p class="small text-secondary mb-2">{{ $badge->description }}</p>
                @if($badge->pivot->award_reason)
                    <div class="small fst-italic text-secondary border-top pt-2">{{ $badge->pivot->award_reason }}</div>
                @endif
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="pk-card">
                <x-empty-state icon="bi-award" title="Belum ada badge diperoleh" description="Terus aktif mengikuti kegiatan dan mengumpulkan poin untuk membuka badge apresiasi." />
            </div>
        </div>
    @endforelse
</div>

@if($availableBadges->isNotEmpty())
    <h2 class="h6 mb-3 text-secondary">Target Badge Selanjutnya ({{ $availableBadges->count() }})</h2>
    <div class="row g-3">
        @foreach($availableBadges as $badge)
            <div class="col-md-6 col-lg-4">
                <div class="pk-card p-4 h-100 opacity-75">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="pk-stat-icon pk-icon-slate"><i class="bi {{ $badge->icon }}"></i></div>
                        <div>
                            <div class="fw-bold text-dark">{{ $badge->name }}</div>
                            <div class="small text-secondary">Belum diperoleh</div>
                        </div>
                    </div>
                    <p class="small text-secondary mb-0">{{ $badge->description }}</p>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
