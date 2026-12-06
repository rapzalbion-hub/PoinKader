@extends('layouts.app')

@section('title', 'Detail Anggota — ' . $member->full_name)
@section('page-title', 'Detail Kader')
@section('page-subtitle', $member->organization->value . ' — ' . $member->full_name)

@section('content')
@if(session('generated_credentials'))
    @php($creds = session('generated_credentials'))
    <div class="alert alert-success border-success bg-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4" role="alert" style="border-radius:12px;">
        <div>
            <div class="fw-bold text-success mb-1"><i class="bi bi-key-fill me-1"></i> Kredensial Akun Anggota Baru</div>
            <div class="small text-secondary mb-1">Catat dan serahkan informasi login berikut kepada kader (password awal hanya ditampilkan sekali):</div>
            <div class="d-flex flex-wrap gap-3 small">
                <span>ID Anggota: <strong class="font-monospace text-dark">{{ $creds['member_code'] }}</strong></span>
                <span>Username: <strong class="font-monospace text-dark">{{ $creds['username'] }}</strong></span>
                <span>Password Awal: <strong class="font-monospace text-dark">{{ $creds['password'] }}</strong></span>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="pk-card p-4 text-center h-100">
            <div class="mb-3 d-flex justify-content-center">
                @if($member->photo_path)
                    <img src="{{ asset('storage/' . $member->photo_path) }}" alt="{{ $member->full_name }}" class="pk-avatar" style="width:92px;height:92px;">
                @else
                    <div class="pk-avatar" style="width:92px;height:92px;font-size:1.8rem;">
                        {{ mb_strtoupper(mb_substr($member->full_name, 0, 2)) }}
                    </div>
                @endif
            </div>
            <h2 class="h5 mb-1">{{ $member->full_name }}</h2>
            <div class="small text-secondary mb-2">{{ '@' . $member->user->username }} &middot; {{ $member->user->email }}</div>
            <div class="d-flex justify-content-center gap-2 mb-3">
                <span class="pk-badge pk-badge-{{ strtolower($member->organization->value) }}">{{ $member->organization->value }}</span>
                @if($member->status === 'active')
                    <x-status-badge type="success">Aktif</x-status-badge>
                @else
                    <x-status-badge type="secondary">Nonaktif</x-status-badge>
                @endif
            </div>

            <div class="p-3 rounded-3 bg-light mb-3">
                <div class="small text-secondary">Total Poin Ledger</div>
                <div class="fs-2 fw-bold" style="color:var(--pk-primary);">{{ number_format($totalPoints) }}</div>
            </div>

            <div class="text-start small d-grid gap-2 border-top pt-3">
                <div class="d-flex justify-content-between"><span class="text-secondary">ID Anggota</span><span class="fw-medium">{{ $member->member_code ?? '-' }}</span></div>
                <div class="d-flex justify-content-between"><span class="text-secondary">No. HP</span><span class="fw-medium">{{ $member->phone ?? '-' }}</span></div>
                <div class="d-flex justify-content-between"><span class="text-secondary">Bergabung</span><span class="fw-medium">{{ $member->joined_at->translatedFormat('d M Y') }}</span></div>
                <div>
                    <div class="text-secondary">Alamat</div>
                    <div class="fw-medium">{{ $member->address ?? '-' }}</div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <a href="{{ route($routePrefix . '.members.edit', $member) }}" class="btn btn-emerald btn-sm flex-fill">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <a href="{{ route($routePrefix . '.members.index') }}" class="btn btn-light border btn-sm flex-fill">
                    <i class="bi bi-arrow-left"></i> Daftar
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-8 d-flex flex-column gap-3 min-w-0">
        <!-- Badge -->
        <div class="pk-card">
            <div class="pk-card-header">
                <h3 class="h6 mb-0">Badge Diperoleh ({{ $member->badges->count() }})</h3>
            </div>
            <div class="pk-card-body">
                @if($member->badges->isNotEmpty())
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($member->badges as $badge)
                            <span class="pk-badge pk-badge-emerald py-2 px-3">
                                <i class="bi {{ $badge->icon }}"></i> {{ $badge->name }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <div class="small text-secondary">Kader ini belum memperoleh badge.</div>
                @endif
            </div>
        </div>

        <!-- Riwayat Presensi -->
        <x-data-table title="Riwayat Presensi Kader">
            <thead>
                <tr>
                    <th>Kegiatan</th>
                    <th>Waktu Check-in</th>
                    <th>Peran</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $att)
                    <tr>
                        <td class="fw-medium text-dark pk-col-wrap">{{ $att->activity->title }}</td>
                        <td class="small pk-col-nowrap">{{ $att->checked_in_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="small text-capitalize pk-col-nowrap">{{ $att->participation_role }}</td>
                        <td class="pk-col-nowrap"><x-status-badge :type="$att->status->badgeColor()">{{ $att->status->label() }}</x-status-badge></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-4 small">Belum ada riwayat presensi.</td></tr>
                @endforelse
            </tbody>
            @if($attendances->hasPages())
                <x-slot:footer>{{ $attendances->links() }}</x-slot:footer>
            @endif
        </x-data-table>

        <!-- Riwayat Transaksi Poin -->
        <x-data-table title="Ledger Transaksi Poin">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jenis</th>
                    <th>Keterangan</th>
                    <th class="text-end">Poin</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pointTransactions as $tx)
                    <tr>
                        <td class="small pk-col-nowrap">{{ $tx->transacted_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="pk-col-nowrap"><x-status-badge :type="$tx->transaction_type->badgeColor()">{{ $tx->transaction_type->value }}</x-status-badge></td>
                        <td class="small pk-col-wrap">{{ $tx->reason }}</td>
                        <td class="text-end pk-col-nowrap fw-bold {{ $tx->points >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $tx->points >= 0 ? '+' : '' }}{{ $tx->points }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-4 small">Belum ada transaksi poin.</td></tr>
                @endforelse
            </tbody>
            @if($pointTransactions->hasPages())
                <x-slot:footer>{{ $pointTransactions->links() }}</x-slot:footer>
            @endif
        </x-data-table>
    </div>
</div>
@endsection
