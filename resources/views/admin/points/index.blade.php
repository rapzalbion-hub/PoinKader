@extends('layouts.app')

@section('title', 'Transaksi Poin & Koreksi')
@section('page-title', 'Ledger Transaksi Poin')
@section('page-subtitle', 'Riwayat transaksi poin bersifat immutable — koreksi selalu dicatat sebagai transaksi baru')

@section('content')
<div class="pk-card mb-4">
    <div class="pk-card-header">
        <h2 class="h6 mb-0">Penyesuaian Poin Manual (ADJUSTMENT)</h2>
        <span class="pk-badge pk-badge-warning">Khusus Admin Utama</span>
    </div>
    <div class="pk-card-body">
        <form method="POST" action="{{ route('admin.points.adjust') }}" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label small mb-1">Anggota <span class="text-danger">*</span></label>
                <select name="member_id" class="form-select form-select-sm @error('member_id') is-invalid @enderror" required>
                    <option value="">-- Pilih Kader --</option>
                    @foreach($members as $m)
                        <option value="{{ $m->id }}" @selected((string) old('member_id') === (string) $m->id)>
                            {{ $m->full_name }} ({{ $m->organization->value }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Periode <span class="text-danger">*</span></label>
                <select name="period_id" class="form-select form-select-sm" required>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected((string) old('period_id', $activePeriod?->id) === (string) $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Poin (+/-) <span class="text-danger">*</span></label>
                <input type="number" name="points" value="{{ old('points') }}" class="form-control form-control-sm @error('points') is-invalid @enderror" placeholder="Misal: 15 atau -10" required>
                @error('points') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">Alasan Wajib <span class="text-danger">*</span></label>
                <div class="input-group input-group-sm">
                    <input type="text" name="reason" value="{{ old('reason') }}" class="form-control @error('reason') is-invalid @enderror" placeholder="Jelaskan alasan penyesuaian..." required>
                    <button type="submit" class="btn btn-emerald">Catat</button>
                </div>
                @error('reason') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
        </form>
    </div>
</div>

<x-data-table title="Riwayat Ledger Poin">
    <x-slot:filters>
        <form method="GET" action="{{ route('admin.points.index') }}" class="row g-2 align-items-end">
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
                <a href="{{ route('admin.points.index') }}" class="btn btn-light border btn-sm">Reset</a>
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
                    <div class="pk-point-mobile-actor">Dicatat oleh {{ $tx->creator->name }}</div>
                    <div class="pk-mobile-record-actions">
                        @if($tx->transaction_type !== \App\Enums\PointTransactionType::Reversal && ! in_array($tx->id, $reversedIds, true))
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#reverseTxModal" data-reverse-url="{{ route('admin.points.reverse', $tx) }}" data-tx-label="#{{ $tx->id }} ({{ $tx->member->full_name }}, {{ $tx->points }} pt)">
                                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Buat reversal
                            </button>
                        @elseif(in_array($tx->id, $reversedIds, true))
                            <span class="small text-secondary">Sudah dikoreksi</span>
                        @else
                            <span class="small text-secondary">Tidak tersedia</span>
                        @endif
                    </div>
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
            <th>Keterangan &amp; Aktor</th>
            <th class="text-end">Poin</th>
            <th class="pk-col-actions">Koreksi</th>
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
                <td class="small pk-col-wrap">
                    <div>{{ $tx->reason }}</div>
                    <div class="text-secondary" style="font-size:0.74rem;">Oleh: {{ $tx->creator->name }} &middot; {{ $tx->period->name }}</div>
                </td>
                <td class="text-end pk-col-nowrap fw-bold {{ $tx->points >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $tx->points >= 0 ? '+' : '' }}{{ $tx->points }}
                </td>
                <td class="pk-col-actions">
                    @if($tx->transaction_type !== \App\Enums\PointTransactionType::Reversal && ! in_array($tx->id, $reversedIds, true))
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger"
                            data-bs-toggle="modal"
                            data-bs-target="#reverseTxModal"
                            data-reverse-url="{{ route('admin.points.reverse', $tx) }}"
                            data-tx-label="#{{ $tx->id }} ({{ $tx->member->full_name }}, {{ $tx->points }} pt)"
                        >
                            Reversal
                        </button>
                    @elseif(in_array($tx->id, $reversedIds, true))
                        <span class="small text-secondary">Sudah dikoreksi</span>
                    @else
                        <span class="small text-secondary">-</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty-state icon="bi-coin" title="Belum ada transaksi poin" /></td></tr>
        @endforelse
    </tbody>
    @if($transactions->hasPages())
        <x-slot:footer>{{ $transactions->links() }}</x-slot:footer>
    @endif
</x-data-table>

<!-- Modal Reversal -->
<div class="modal fade" id="reverseTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:14px;">
            <form method="POST" id="reverseTxForm" action="">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Buat Transaksi Koreksi (REVERSAL)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary mb-3">
                        Transaksi asli <strong id="reverseTxLabel" class="text-dark"></strong> tidak dihapus. Sistem akan mencatat baris <strong>REVERSAL</strong> bernilai kebalikannya.
                    </p>
                    <label class="form-label">Alasan Koreksi <span class="text-danger">*</span></label>
                    <textarea name="reason" rows="3" class="form-control" required minlength="5" placeholder="Jelaskan kesalahan yang dikoreksi..."></textarea>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Catat Reversal</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('reverseTxModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', (event) => {
        const btn = event.relatedTarget;
        document.getElementById('reverseTxForm').setAttribute('action', btn.getAttribute('data-reverse-url'));
        document.getElementById('reverseTxLabel').textContent = btn.getAttribute('data-tx-label');
    });
});
</script>
@endpush
