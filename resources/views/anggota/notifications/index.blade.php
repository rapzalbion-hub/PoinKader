@extends('layouts.app')

@section('title', 'Notifikasi')
@section('page-title', 'Notifikasi Pribadi')
@section('page-subtitle', 'Pemberitahuan kegiatan, presensi, poin, dan badge milik Anda')

@section('content')
<div class="pk-card">
    <div class="pk-card-header">
        <h2 class="h6 mb-0">Daftar Notifikasi</h2>
        <form method="POST" action="{{ route('anggota.notifications.read-all') }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn btn-sm btn-outline-emerald">
                <i class="bi bi-check2-all"></i> Tandai Semua Dibaca
            </button>
        </form>
    </div>

    <div class="list-group list-group-flush">
        @forelse($notifications as $notif)
            <div class="list-group-item py-3 px-4 d-flex flex-wrap justify-content-between align-items-start gap-3 {{ $notif->read_at ? '' : 'bg-light' }}">
                <div class="min-w-0 flex-fill">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        @if(! $notif->read_at)
                            <span class="badge rounded-pill bg-success" style="font-size:0.65rem;">Baru</span>
                        @endif
                        <span class="fw-semibold text-dark">{{ $notif->title }}</span>
                    </div>
                    <p class="small text-secondary mb-1">{{ $notif->message }}</p>
                    <div class="text-muted" style="font-size:0.76rem;">
                        <i class="bi bi-clock me-1"></i>{{ $notif->created_at->translatedFormat('d M Y, H:i') }} WIB ({{ $notif->created_at->diffForHumans() }})
                    </div>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    @if($notif->action_url)
                        <a href="{{ $notif->action_url }}" class="btn btn-sm btn-light border">Buka</a>
                    @endif
                    @if(! $notif->read_at)
                        <form method="POST" action="{{ route('anggota.notifications.read', $notif) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-emerald">Tandai Dibaca</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <x-empty-state icon="bi-bell" title="Belum ada notifikasi" description="Semua pemberitahuan kegiatan, verifikasi presensi, poin, dan badge akan tampil di sini." />
        @endforelse
    </div>

    @if($notifications->hasPages())
        <div class="p-3 border-top">{{ $notifications->links() }}</div>
    @endif
</div>
@endsection
