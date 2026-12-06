@extends('layouts.app')

@section('title', 'Badge & Penghargaan')
@section('page-title', 'Manajemen Badge & Penghargaan')
@section('page-subtitle', 'Kelola lencana apresiasi otomatis dan pemberian manual kepada kader aktif')

@section('content')
<!-- Pemberian Badge Manual -->
<div class="pk-card mb-4">
    <div class="pk-card-header">
        <div>
            <h2 class="h6 mb-0">Anugerahkan Badge Secara Manual</h2>
            <div class="small text-secondary">Berikan penghargaan khusus kepada kader yang berprestasi</div>
        </div>
        <form method="POST" action="{{ route('admin.badges.evaluate-all') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-emerald">
                <i class="bi bi-magic"></i> Evaluasi Badge Otomatis
            </button>
        </form>
    </div>
    <div class="pk-card-body">
        <form method="POST" action="{{ route('admin.badges.award') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="form-label small mb-1">Pilih Kader <span class="text-danger">*</span></label>
                <select name="member_id" class="form-select form-select-sm" required>
                    <option value="">-- Pilih Kader --</option>
                    @foreach($members as $m)
                        <option value="{{ $m->id }}">{{ $m->full_name }} ({{ $m->organization->value }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Pilih Badge <span class="text-danger">*</span></label>
                <select name="badge_id" class="form-select form-select-sm" required>
                    <option value="">-- Pilih Badge --</option>
                    @foreach($badges->where('is_active', true) as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small mb-1">Catatan / Alasan Apresiasi <span class="text-danger">*</span></label>
                <div class="input-group input-group-sm">
                    <input type="text" name="award_reason" class="form-control" placeholder="Contoh: Kontribusi luar biasa panitia MAKESTA" required>
                    <button type="submit" class="btn btn-emerald">Berikan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Master Badge Full-Width -->
<x-data-table title="Master Badge POIN KADER" subtitle="Daftar seluruh badge otomatis dan penghargaan manual">
    <x-slot:actions>
        <button type="button" class="btn btn-emerald btn-sm" data-bs-toggle="modal" data-bs-target="#createBadgeModal">
            <i class="bi bi-plus-lg"></i> Tambah Badge
        </button>
    </x-slot:actions>

    <thead>
        <tr>
            <th>Badge</th>
            <th>Aturan Perolehan</th>
            <th class="text-center">Penerima</th>
            <th>Status</th>
            <th class="pk-col-actions">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($badges as $badge)
            @php
                $ruleLabel = match ($badge->rule_type) {
                    'min_points' => 'Minimal ' . $badge->rule_threshold . ' poin',
                    'min_attendances' => 'Minimal ' . $badge->rule_threshold . ' kehadiran disetujui',
                    'category_attendances' => 'Minimal ' . $badge->rule_threshold . ' hadir (' . ($badge->ruleCategory?->name ?? 'Kategori') . ')',
                    default => 'Pemberian manual Admin Utama',
                };
            @endphp
            <tr>
                <td class="pk-col-wrap">
                    <div class="d-flex align-items-center gap-3">
                        <div class="pk-stat-icon pk-icon-{{ in_array($badge->color, ['emerald','info','warning','danger'], true) ? $badge->color : 'emerald' }}" style="width:40px;height:40px;font-size:1.1rem;">
                            <i class="bi {{ $badge->icon }}"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="fw-semibold text-dark">{{ $badge->name }}</div>
                            <div class="small text-secondary">{{ $badge->description ?: '-' }}</div>
                        </div>
                    </div>
                </td>
                <td class="pk-col-nowrap small">
                    <span class="pk-badge {{ $badge->rule_type === 'manual' ? 'pk-badge-warning' : 'pk-badge-info' }}">
                        {{ $ruleLabel }}
                    </span>
                </td>
                <td class="text-center pk-col-nowrap fw-semibold small">{{ $badge->member_badges_count }} kader</td>
                <td class="pk-col-nowrap">
                    @if($badge->is_active)
                        <x-status-badge type="success" icon="bi-check-circle-fill">Aktif</x-status-badge>
                    @else
                        <x-status-badge type="secondary" icon="bi-slash-circle">Nonaktif</x-status-badge>
                    @endif
                </td>
                <td class="pk-col-actions">
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-emerald"
                        data-bs-toggle="modal"
                        data-bs-target="#editBadgeModal"
                        data-action="{{ route('admin.badges.update', $badge) }}"
                        data-name="{{ $badge->name }}"
                        data-description="{{ $badge->description }}"
                        data-rule-type="{{ $badge->rule_type }}"
                        data-threshold="{{ $badge->rule_threshold }}"
                        data-active="{{ $badge->is_active ? '1' : '0' }}"
                    >
                        <i class="bi bi-pencil"></i> Edit
                    </button>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><x-empty-state icon="bi-award" title="Belum ada master badge" /></td></tr>
        @endforelse
    </tbody>
</x-data-table>

<!-- Modal Tambah Badge -->
<div class="modal fade" id="createBadgeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:14px;">
            <form method="POST" action="{{ route('admin.badges.store') }}">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Buat Badge Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Badge <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" rows="2" class="form-control"></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Ikon Bootstrap</label>
                            <input type="text" name="icon" value="bi-award-fill" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Warna</label>
                            <select name="color" class="form-select">
                                <option value="emerald">Emerald</option>
                                <option value="warning">Emas / Warning</option>
                                <option value="info">Biru / Info</option>
                                <option value="success">Hijau / Success</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Aturan</label>
                        <select name="rule_type" class="form-select">
                            <option value="manual">Manual oleh Admin Utama</option>
                            <option value="min_points">Minimal Total Poin</option>
                            <option value="min_attendances">Minimal Presensi Disetujui</option>
                            <option value="category_attendances">Minimal Hadir di Kategori Tertentu</option>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Ambang Batas</label>
                            <input type="number" name="rule_threshold" min="1" class="form-control" placeholder="Misal: 100">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Kategori (Jika Perlu)</label>
                            <select name="rule_category_id" class="form-select">
                                <option value="">-- Tidak Perlu --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-emerald"><i class="bi bi-check-lg"></i> Tambah Badge</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Badge -->
<div class="modal fade" id="editBadgeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:14px;">
            <form method="POST" id="editBadgeForm" action="">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Edit Master Badge</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_badge_name" class="form-label">Nama Badge <span class="text-danger">*</span></label>
                        <input type="text" id="edit_badge_name" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_badge_desc" class="form-label">Deskripsi</label>
                        <textarea id="edit_badge_desc" name="description" rows="2" class="form-control"></textarea>
                    </div>
                    <div class="row g-2">
                        <div class="col-6" id="editBadgeThresholdWrap">
                            <label for="edit_badge_threshold" class="form-label">Ambang Batas</label>
                            <input type="number" id="edit_badge_threshold" name="rule_threshold" min="1" class="form-control">
                        </div>
                        <div class="col-6">
                            <label for="edit_badge_active" class="form-label">Status</label>
                            <select id="edit_badge_active" name="is_active" class="form-select">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-emerald"><i class="bi bi-check-lg"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('editBadgeModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', (event) => {
        const btn = event.relatedTarget;
        const ruleType = btn.getAttribute('data-rule-type');
        document.getElementById('editBadgeForm').setAttribute('action', btn.getAttribute('data-action'));
        document.getElementById('edit_badge_name').value = btn.getAttribute('data-name') || '';
        document.getElementById('edit_badge_desc').value = btn.getAttribute('data-description') || '';
        document.getElementById('edit_badge_threshold').value = btn.getAttribute('data-threshold') || '';
        document.getElementById('edit_badge_active').value = btn.getAttribute('data-active') || '1';
        document.getElementById('editBadgeThresholdWrap').style.display = ruleType === 'manual' ? 'none' : '';
    });
});
</script>
@endpush
