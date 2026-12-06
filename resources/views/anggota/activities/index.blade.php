@extends('layouts.app')

@section('title', 'Daftar Kegiatan')
@section('page-title', 'Kegiatan Organisasi')
@section('page-subtitle', 'Agenda yang tersedia untuk kader ' . $member->organization->value . ' & Gabungan')

@section('content')
<div class="pk-card p-3 mb-4">
    <form method="GET" action="{{ route('anggota.activities.index') }}" class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label small mb-1">Cari Kegiatan</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Ketik nama kegiatan atau lokasi...">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Kategori</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-emerald btn-sm flex-fill"><i class="bi bi-search"></i> Cari</button>
            <a href="{{ route('anggota.activities.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="row g-3">
    @forelse($activities as $activity)
        <div class="col-md-6 col-xl-4">
            <div class="pk-card h-100 d-flex flex-column overflow-hidden">
                @if($activity->poster_path)
                    <img src="{{ asset('storage/' . $activity->poster_path) }}" alt="{{ $activity->title }}" class="w-100" style="height:170px;object-fit:cover;">
                @else
                    <div class="d-flex align-items-center justify-content-center" style="height:120px;background:var(--pk-light-green);color:var(--pk-primary-dark);">
                        <i class="bi bi-calendar-event fs-1"></i>
                    </div>
                @endif
                <div class="pk-card-body d-flex flex-column flex-fill">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <span class="pk-badge pk-badge-emerald">{{ $activity->category->name }}</span>
                        <x-status-badge :type="$activity->status->badgeColor()">{{ $activity->status->label() }}</x-status-badge>
                    </div>
                    <h2 class="h6 mb-2">{{ $activity->title }}</h2>
                    <div class="small text-secondary d-grid gap-1 mb-3">
                        <div><i class="bi bi-calendar3 me-1"></i>{{ $activity->activity_date->translatedFormat('d M Y') }} &middot; {{ substr($activity->start_time, 0, 5) }} WIB</div>
                        <div><i class="bi bi-geo-alt me-1"></i>{{ $activity->location }}</div>
                        <div><i class="bi bi-people me-1"></i>{{ $activity->target_organization->label() }}</div>
                    </div>
                    <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top">
                        @if($activity->pointRule)
                            <span class="small fw-bold" style="color:var(--pk-primary);">+{{ $activity->pointRule->points }} Poin</span>
                        @else
                            <span class="small text-secondary">-</span>
                        @endif
                        <a href="{{ route('anggota.activities.show', $activity) }}" class="btn btn-sm btn-outline-emerald">Detail</a>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="pk-card">
                <x-empty-state icon="bi-calendar-event" title="Belum ada kegiatan tersedia" description="Agenda terbaru IPNU & IPPNU Desa Nglarangan akan tampil di sini." />
            </div>
        </div>
    @endforelse
</div>

@if($activities->hasPages())
    <div class="mt-4">{{ $activities->links() }}</div>
@endif
@endsection
