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

<x-data-table
    :title="$type === 'monthly' ? 'Leaderboard Bulan ' . \Carbon\Carbon::createFromFormat('Y-m', $monthParam)->translatedFormat('F Y') : 'Leaderboard ' . ($selectedPeriod?->name ?? 'Periode')"
    :subtitle="$organization ? 'Filter Organisasi: ' . $organization : 'Gabungan IPNU & IPPNU Desa Nglarangan'"
>
    <thead>
        <tr>
            <th style="width:85px;">Peringkat</th>
            <th>Nama Kader</th>
            <th>Organisasi</th>
            <th class="text-center">Presensi Disetujui</th>
            <th class="text-end">Total Poin</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rankings as $row)
            @php
                $isMe = auth()->user()->member?->id === $row->id;
            @endphp
            <tr class="{{ $isMe ? 'table-success' : '' }}">
                <td class="pk-col-nowrap">
                    @if($row->rank === 1)
                        <span class="pk-badge pk-badge-warning"><i class="bi bi-trophy-fill"></i> #1</span>
                    @elseif($row->rank === 2)
                        <span class="pk-badge pk-badge-secondary"><i class="bi bi-award-fill"></i> #2</span>
                    @elseif($row->rank === 3)
                        <span class="pk-badge pk-badge-info"><i class="bi bi-award"></i> #3</span>
                    @else
                        <span class="fw-bold text-secondary">#{{ $row->rank }}</span>
                    @endif
                </td>
                <td class="pk-col-nowrap">
                    <div class="fw-semibold text-dark">
                        {{ $row->full_name }}
                        @if($isMe)
                            <span class="pk-badge pk-badge-emerald ms-1">Anda</span>
                        @endif
                    </div>
                    @if($row->member_code)
                        <div class="small text-secondary">{{ $row->member_code }}</div>
                    @endif
                </td>
                <td class="pk-col-nowrap">
                    <span class="pk-badge pk-badge-{{ strtolower($row->organization->value) }}">{{ $row->organization->value }}</span>
                </td>
                <td class="text-center pk-col-nowrap small fw-semibold">{{ $row->approved_attendances }}</td>
                <td class="text-end pk-col-nowrap fw-bold fs-6" style="color:var(--pk-primary);">
                    {{ number_format($row->total_points) }} pt
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state icon="bi-trophy" title="Belum ada data peringkat" description="Peringkat akan muncul setelah ada anggota aktif dan transaksi poin pada periode ini." />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-data-table>
@endsection
