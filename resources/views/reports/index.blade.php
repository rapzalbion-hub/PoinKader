@extends('layouts.app')

@section('title', 'Laporan Organisasi')
@section('page-title', $canExport ? 'Laporan & Ekspor Data' : 'Laporan Operasional')
@section('page-subtitle', 'Pantau laporan anggota, kegiatan, kehadiran, poin, leaderboard, dan aktivitas kader')

@section('content')
<div class="pk-card p-3 mb-4">
    <form method="GET" action="{{ route($routePrefix . '.reports.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Jenis Laporan</label>
            <select name="report_type" class="form-select form-select-sm">
                <option value="members" @selected($reportType === 'members')>Laporan Data Anggota</option>
                <option value="activities" @selected($reportType === 'activities')>Laporan Kegiatan</option>
                <option value="attendances" @selected($reportType === 'attendances')>Laporan Kehadiran</option>
                <option value="points" @selected($reportType === 'points')>Laporan Poin</option>
                <option value="leaderboard" @selected($reportType === 'leaderboard')>Laporan Leaderboard</option>
                <option value="member_activities" @selected($reportType === 'member_activities')>Laporan Aktivitas Anggota</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Organisasi</label>
            <select name="organization" class="form-select form-select-sm">
                <option value="">Gabungan</option>
                <option value="IPNU" @selected(($filters['organization'] ?? '') === 'IPNU')>IPNU</option>
                <option value="IPPNU" @selected(($filters['organization'] ?? '') === 'IPPNU')>IPPNU</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Periode</label>
            <select name="period_id" class="form-select form-select-sm">
                <option value="">Semua / Aktif</option>
                @foreach($periods as $p)
                    <option value="{{ $p->id }}" @selected((string) ($filters['period_id'] ?? '') === (string) $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-1">
            <button type="submit" class="btn btn-emerald btn-sm w-100"><i class="bi bi-funnel-fill"></i></button>
        </div>

        <div class="col-md-5 mt-2">
            <label class="form-label small mb-1">Filter Kegiatan Spesifik (Opsional)</label>
            <select name="activity_id" class="form-select form-select-sm">
                <option value="">Semua Kegiatan</option>
                @foreach($activities as $act)
                    <option value="{{ $act->id }}" @selected((string) ($filters['activity_id'] ?? '') === (string) $act->id)>
                        {{ $act->title }} ({{ $act->activity_date->format('d/m/Y') }})
                    </option>
                @endforeach
            </select>
        </div>
    </form>
</div>

<x-data-table :title="$dataset['title']" :subtitle="'Menampilkan ' . count($dataset['rows']) . ' baris data'">
    @if($canExport)
        <x-slot:actions>
            <a href="{{ route('admin.reports.export-pdf', array_merge(['report_type' => $reportType], $filters)) }}" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-file-earmark-pdf-fill"></i> Ekspor PDF
            </a>
            <a href="{{ route('admin.reports.export-excel', array_merge(['report_type' => $reportType], $filters)) }}" class="btn btn-emerald btn-sm">
                <i class="bi bi-file-earmark-spreadsheet-fill"></i> Ekspor Excel (.xlsx)
            </a>
        </x-slot:actions>
    @endif

    <x-slot:mobileContent>
        <div class="pk-mobile-record-list">
            @forelse($dataset['rows'] as $row)
                <article class="pk-mobile-record-card pk-report-mobile-card">
                    @foreach($row as $idx => $cell)
                        <div class="pk-report-mobile-field {{ $loop->first ? 'pk-report-mobile-primary' : '' }}">
                            <span class="pk-mobile-record-label">{{ $dataset['columns'][$idx] ?? 'Data' }}</span>
                            <span>{{ $cell }}</span>
                        </div>
                    @endforeach
                </article>
            @empty
                <x-empty-state icon="bi-file-earmark-bar-graph" title="Tidak ada data untuk filter ini" description="Ubah rentang tanggal atau filter laporan untuk menampilkan data." />
            @endforelse
        </div>
    </x-slot:mobileContent>

    <thead>
        <tr>
            @foreach($dataset['columns'] as $col)
                <th>{{ $col }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse($dataset['rows'] as $row)
            <tr>
                @foreach($row as $idx => $cell)
                    <td class="small {{ is_int($cell) ? 'pk-col-nowrap fw-semibold' : ($idx === 0 ? 'pk-col-nowrap text-secondary' : 'pk-col-nowrap') }}">{{ $cell }}</td>
                @endforeach
            </tr>
        @empty
            <tr>
                <td colspan="{{ count($dataset['columns']) }}">
                    <x-empty-state icon="bi-file-earmark-bar-graph" title="Tidak ada data untuk filter ini" description="Ubah rentang tanggal atau filter laporan untuk menampilkan data." />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-data-table>
@endsection
