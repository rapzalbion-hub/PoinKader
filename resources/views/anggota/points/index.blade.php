@extends('layouts.app')

@section('title', 'Riwayat Poin Saya')
@section('page-title', 'Poin & Riwayat Kontribusi')
@section('page-subtitle', 'Catatan transparan seluruh perolehan poin pribadi Anda')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <x-stat-card
            label="Total Poin Keseluruhan"
            :value="number_format($totalPoints)"
            icon="bi-coin"
            variant="emerald"
            subtitle="Akumulasi seluruh ledger poin Anda"
        />
    </div>
    <div class="col-md-6">
        <x-stat-card
            label="Poin Periode Aktif"
            :value="number_format($periodPoints)"
            icon="bi-trophy-fill"
            variant="warning"
            :subtitle="$activePeriod?->name ?? '-'"
        />
    </div>
</div>

<x-data-table title="Rincian Transaksi Poin Pribadi">
    <x-slot:mobileContent>
        <div class="pk-mobile-record-list">
            @forelse($transactions as $tx)
                <article class="pk-mobile-record-card pk-point-mobile-card">
                    <div class="pk-point-mobile-heading">
                        <span class="pk-mobile-record-label">{{ $tx->transacted_at->translatedFormat('d M Y, H:i') }}</span>
                        <x-status-badge :type="$tx->transaction_type->badgeColor()">{{ $tx->transaction_type->label() }}</x-status-badge>
                    </div>
                    <div class="pk-point-mobile-value {{ $tx->points >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ $tx->points >= 0 ? '+' : '' }}{{ $tx->points }} <span>pt</span>
                    </div>
                    <p class="pk-point-mobile-reason">{{ $tx->reason }}</p>
                    <div class="pk-point-mobile-meta">
                        <div><span class="pk-mobile-record-label">Periode</span><span>{{ $tx->period->name }}</span></div>
                    </div>
                </article>
            @empty
                <x-empty-state icon="bi-coin" title="Belum ada transaksi poin" description="Poin akan tercatat otomatis setelah presensi kegiatan Anda disetujui Pengurus." />
            @endforelse
        </div>
    </x-slot:mobileContent>

    <thead>
        <tr>
            <th>Tanggal</th>
            <th>Jenis</th>
            <th>Kegiatan / Keterangan</th>
            <th>Periode</th>
            <th class="text-end">Poin</th>
        </tr>
    </thead>
    <tbody>
        @forelse($transactions as $tx)
            <tr>
                <td class="small pk-col-nowrap">{{ $tx->transacted_at->translatedFormat('d M Y, H:i') }}</td>
                <td class="pk-col-nowrap"><x-status-badge :type="$tx->transaction_type->badgeColor()">{{ $tx->transaction_type->label() }}</x-status-badge></td>
                <td class="small pk-col-wrap">{{ $tx->reason }}</td>
                <td class="small text-secondary pk-col-nowrap">{{ $tx->period->name }}</td>
                <td class="text-end pk-col-nowrap fw-bold {{ $tx->points >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $tx->points >= 0 ? '+' : '' }}{{ $tx->points }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state icon="bi-coin" title="Belum ada transaksi poin" description="Poin akan tercatat otomatis setelah presensi kegiatan Anda disetujui Pengurus." />
                </td>
            </tr>
        @endforelse
    </tbody>
    @if($transactions->hasPages())
        <x-slot:footer>{{ $transactions->links() }}</x-slot:footer>
    @endif
</x-data-table>
@endsection
