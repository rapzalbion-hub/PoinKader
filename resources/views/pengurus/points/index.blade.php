@extends('layouts.app')

@section('title', 'Riwayat Poin Kader')
@section('page-title', 'Riwayat Poin Kader')
@section('page-subtitle', 'Pantau ledger transaksi poin seluruh kader IPNU & IPPNU (Read-only)')

@section('content')
<x-data-table title="Ledger Transaksi Poin Kader">
    <x-slot:filters>
        <form method="GET" action="{{ route('pengurus.points.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Anggota</label>
                <select name="member_id" class="form-select form-select-sm">
                    <option value="">Semua Anggota</option>
                    @foreach($members as $m)
                        <option value="{{ $m->id }}" @selected((string) request('member_id') === (string) $m->id)>{{ $m->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Periode</label>
                <select name="period_id" class="form-select form-select-sm">
                    <option value="">Semua Periode</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected((string) request('period_id') === (string) $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Jenis</label>
                <select name="transaction_type" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="EARN" @selected(request('transaction_type') === 'EARN')>EARN</option>
                    <option value="ADJUSTMENT" @selected(request('transaction_type') === 'ADJUSTMENT')>ADJUSTMENT</option>
                    <option value="REVERSAL" @selected(request('transaction_type') === 'REVERSAL')>REVERSAL</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-emerald btn-sm flex-fill">Filter</button>
                <a href="{{ route('pengurus.points.index') }}" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </x-slot:filters>

    <x-slot:mobileContent>
        <div class="pk-mobile-record-list">
            @forelse($transactions as $tx)
                <article class="pk-mobile-record-card pk-point-mobile-card">
                    <div class="pk-point-mobile-heading">
                        <div class="min-w-0">
                            <h3 class="pk-point-mobile-member">{{ $tx->member->full_name }}</h3>
                            <span class="pk-badge pk-badge-{{ strtolower($tx->member->organization->value) }}">{{ $tx->member->organization->value }}</span>
                        </div>
                        <x-status-badge :type="$tx->transaction_type->badgeColor()">{{ $tx->transaction_type->value }}</x-status-badge>
                    </div>
                    <div class="pk-point-mobile-value {{ $tx->points >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ $tx->points >= 0 ? '+' : '' }}{{ $tx->points }} <span>pt</span>
                    </div>
                    <div class="pk-point-mobile-meta">
                        <div><span class="pk-mobile-record-label">Waktu</span><span>{{ $tx->transacted_at->translatedFormat('d M Y, H:i') }}</span></div>
                        <div><span class="pk-mobile-record-label">Periode</span><span>{{ $tx->period->name }}</span></div>
                    </div>
                    <p class="pk-point-mobile-reason">{{ $tx->reason }}</p>
                </article>
            @empty
                <x-empty-state icon="bi-coin" title="Belum ada transaksi poin" />
            @endforelse
        </div>
    </x-slot:mobileContent>

    <thead>
        <tr>
            <th>Waktu</th>
            <th>Kader</th>
            <th>Jenis</th>
            <th>Keterangan</th>
            <th class="text-end">Poin</th>
        </tr>
    </thead>
    <tbody>
        @forelse($transactions as $tx)
            <tr>
                <td class="small pk-col-nowrap">{{ $tx->transacted_at->translatedFormat('d M Y H:i') }}</td>
                <td class="pk-col-nowrap">
                    <div class="fw-semibold small text-dark">{{ $tx->member->full_name }}</div>
                    <span class="pk-badge pk-badge-{{ strtolower($tx->member->organization->value) }}" style="font-size:0.68rem;">{{ $tx->member->organization->value }}</span>
                </td>
                <td class="pk-col-nowrap"><x-status-badge :type="$tx->transaction_type->badgeColor()">{{ $tx->transaction_type->value }}</x-status-badge></td>
                <td class="small pk-col-wrap">{{ $tx->reason }}</td>
                <td class="text-end pk-col-nowrap fw-bold {{ $tx->points >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $tx->points >= 0 ? '+' : '' }}{{ $tx->points }}
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><x-empty-state icon="bi-coin" title="Belum ada transaksi poin" /></td></tr>
        @endforelse
    </tbody>
    @if($transactions->hasPages())
        <x-slot:footer>{{ $transactions->links() }}</x-slot:footer>
    @endif
</x-data-table>
@endsection
