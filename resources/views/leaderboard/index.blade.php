@extends('layouts.app')

@section('title', 'Leaderboard Kader')
@section('page-title', 'Leaderboard Kader')
@section('page-subtitle', $type === 'monthly' ? 'Peringkat bulanan kader (poin bulan lalu tidak diakumulasi)' : 'Peringkat periode kepengurusan 2 tahun')

@section('content')
<div class="pk-card p-3 mb-4">
    <form method="GET" action="{{ route($routePrefix . '.leaderboard.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Jenis Leaderboard</label>
            <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="monthly" @selected($type === 'monthly')>Leaderboard Bulanan</option>
                <option value="period" @selected($type === 'period')>Leaderboard Periode (2 Tahun)</option>
            </select>
        </div>

        @if($type === 'monthly')
            <div class="col-md-3">
                <label class="form-label small mb-1">Pilih Bulan</label>
                <input type="month" name="month" value="{{ $monthParam }}" class="form-control form-control-sm">
            </div>
        @else
            <div class="col-md-3">
                <label class="form-label small mb-1">Pilih Periode Kepengurusan</label>
                <select name="period_id" class="form-select form-select-sm">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected($selectedPeriod?->id === $p->id)>
                            {{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="col-md-3">
            <label class="form-label small mb-1">Filter Organisasi</label>
            <select name="organization" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Gabungan IPNU &amp; IPPNU</option>
                <option value="IPNU" @selected($organization === 'IPNU')>Khusus IPNU</option>
                <option value="IPPNU" @selected($organization === 'IPPNU')>Khusus IPPNU</option>
            </select>
        </div>

        <div class="col-md-3">
            <button type="submit" class="btn btn-emerald btn-sm w-100">
                <i class="bi bi-funnel-fill"></i> Tampilkan Peringkat
            </button>
        </div>
    </form>
</div>

@php
    $leaderboardTitle = $type === 'monthly'
        ? 'Leaderboard Bulan ' . \Carbon\Carbon::createFromFormat('Y-m', $monthParam)->translatedFormat('F Y')
        : 'Leaderboard ' . ($selectedPeriod?->name ?? 'Periode');
    $leaderboardSubtitle = $organization
        ? 'Peringkat kader ' . $organization
        : 'Gabungan IPNU & IPPNU Desa Nglarangan';
    $podiumRankings = collect([$rankings->get(1), $rankings->get(0), $rankings->get(2)])->filter();
    $remainingRankings = $rankings->skip(3);
    $currentMemberId = auth()->user()->member?->id;
@endphp

<section class="pk-card pk-leaderboard-card" aria-labelledby="leaderboardHeading">
    <div class="pk-card-header">
        <div class="min-w-0">
            <h2 id="leaderboardHeading" class="h6 mb-0">{{ $leaderboardTitle }}</h2>
            <p class="small text-secondary mb-0 mt-1">{{ $leaderboardSubtitle }}</p>
        </div>
        @if($organization)
            <span class="pk-badge pk-badge-{{ strtolower($organization) }}">{{ $organization }}</span>
        @endif
    </div>

    @if($podiumRankings->isNotEmpty())
        <div class="pk-leaderboard-podium" aria-label="Tiga peringkat teratas">
            @foreach($podiumRankings as $row)
                @php
                    $isMe = $currentMemberId === $row->id;
                    $memberInitials = collect(explode(' ', trim($row->full_name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp
                <article class="pk-podium-card pk-podium-card-{{ $row->rank }}{{ $isMe ? ' is-current-member' : '' }}">
                    <div class="pk-podium-rank pk-podium-rank-{{ $row->rank }}">
                        <i class="bi {{ $row->rank === 1 ? 'bi-trophy-fill' : 'bi-award-fill' }}" aria-hidden="true"></i>
                        <span>#{{ $row->rank }}</span>
                    </div>

                    @if($row->photo_path)
                        <img
                            src="{{ asset('storage/' . $row->photo_path) }}"
                            alt="Foto {{ $row->full_name }}"
                            class="pk-podium-avatar"
                            width="72"
                            height="72"
                        >
                    @else
                        <span class="pk-podium-avatar pk-podium-initials" aria-hidden="true">{{ $memberInitials }}</span>
                    @endif

                    <h3 class="pk-podium-name" title="{{ $row->full_name }}">
                        {{ $row->full_name }}
                        @if($isMe)
                            <span class="pk-badge pk-badge-emerald">Anda</span>
                        @endif
                    </h3>
                    <span class="pk-badge pk-badge-{{ strtolower($row->organization->value) }}">{{ $row->organization->value }}</span>
                    @if($row->member_code)
                        <span class="pk-podium-member-code">{{ $row->member_code }}</span>
                    @endif
                    <div class="pk-podium-score">{{ number_format($row->total_points) }} <span>pt</span></div>
                    <div class="pk-podium-attendance">{{ $row->approved_attendances }} presensi</div>
                </article>
            @endforeach
        </div>
    @endif

    @if($remainingRankings->isNotEmpty())
        <div class="pk-leaderboard-list">
            <h3 class="pk-leaderboard-list-heading">Peringkat selanjutnya</h3>
            @foreach($remainingRankings as $row)
                @php
                    $isMe = $currentMemberId === $row->id;
                    $memberInitials = collect(explode(' ', trim($row->full_name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp
                <article class="pk-leaderboard-row{{ $isMe ? ' is-current-member' : '' }}">
                    <span class="pk-leaderboard-row-rank">{{ $row->rank }}</span>
                    @if($row->photo_path)
                        <img
                            src="{{ asset('storage/' . $row->photo_path) }}"
                            alt=""
                            class="pk-leaderboard-row-avatar"
                            width="42"
                            height="42"
                        >
                    @else
                        <span class="pk-leaderboard-row-avatar pk-podium-initials" aria-hidden="true">{{ $memberInitials }}</span>
                    @endif
                    <div class="pk-leaderboard-row-member">
                        <div class="pk-leaderboard-row-name">
                            {{ $row->full_name }}
                            @if($isMe)
                                <span class="pk-badge pk-badge-emerald">Anda</span>
                            @endif
                        </div>
                        <div class="pk-leaderboard-row-meta">
                            <span class="pk-badge pk-badge-{{ strtolower($row->organization->value) }}">{{ $row->organization->value }}</span>
                            @if($row->member_code)
                                <span>{{ $row->member_code }}</span>
                            @endif
                            <span>{{ $row->approved_attendances }} presensi</span>
                        </div>
                    </div>
                    <div class="pk-leaderboard-row-score">
                        <strong>{{ number_format($row->total_points) }}</strong>
                        <span>pt</span>
                    </div>
                </article>
            @endforeach
        </div>
    @elseif($rankings->isEmpty())
        <x-empty-state
            icon="bi-trophy"
            title="Belum ada data peringkat"
            description="Peringkat akan muncul setelah ada anggota aktif dan transaksi poin pada periode ini."
        />
    @endif
</section>
@endsection
