@extends('layouts.app')

@section('title', 'Aturan Poin')
@section('page-title', 'Manajemen Aturan Poin')
@section('page-subtitle', 'Khusus Admin Utama — Tentukan bobot poin setiap jenis kegiatan dan peran kader')

@section('content')
<x-data-table title="Daftar Aturan Poin Global" subtitle="Nilai poin dapat diubah sewaktu-waktu tanpa mengubah riwayat ledger lama">
    <x-slot:actions>
        <button type="button" class="btn btn-emerald btn-sm" data-bs-toggle="modal" data-bs-target="#createRuleModal">
            <i class="bi bi-plus-lg"></i> Tambah Aturan Poin
        </button>
    </x-slot:actions>

    <thead>
        <tr>
            <th style="width:52px;">No</th>
            <th>Nama Aturan</th>
            <th>Kategori</th>
            <th>Peran Kader</th>
            <th class="text-end">Nilai Poin</th>
            <th>Status</th>
            <th class="pk-col-actions">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rules as $index => $rule)
            <tr>
                <td class="text-secondary small">{{ $index + 1 }}</td>
                <td class="pk-col-wrap">
                    <div class="fw-semibold text-dark">{{ $rule->name }}</div>
                    <div class="small text-secondary">{{ $rule->description ?: '-' }} &middot; <code>{{ $rule->code }}</code></div>
                </td>
                <td class="pk-col-nowrap small">{{ $rule->category?->name ?? 'Lintas Kategori' }}</td>
                <td class="pk-col-nowrap">
                    <span class="pk-badge pk-badge-info text-capitalize">{{ $rule->role_type }}</span>
                </td>
                <td class="text-end pk-col-nowrap">
                    <span class="pk-badge pk-badge-emerald fs-6">+{{ $rule->points }} pt</span>
                </td>
                <td class="pk-col-nowrap">
                    @if($rule->is_active)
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
                        data-bs-target="#editRuleModal"
                        data-action="{{ route('admin.point-rules.update', $rule) }}"
                        data-name="{{ $rule->name }}"
                        data-points="{{ $rule->points }}"
                        data-description="{{ $rule->description }}"
                        data-active="{{ $rule->is_active ? '1' : '0' }}"
                    >
                        <i class="bi bi-pencil"></i> Ubah
                    </button>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty-state icon="bi-sliders" title="Belum ada aturan poin" /></td></tr>
        @endforelse
    </tbody>
</x-data-table>

<!-- Modal Tambah Aturan Poin -->
<div class="modal fade" id="createRuleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:14px;">
            <form method="POST" action="{{ route('admin.point-rules.store') }}">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Tambah Aturan Poin Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Aturan <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="Contoh: Rapat Kerja" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Peran Kader <span class="text-danger">*</span></label>
                            <select name="role_type" class="form-select" required>
                                <option value="peserta">Peserta</option>
                                <option value="panitia">Panitia</option>
                                <option value="pemateri">Pemateri</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Nilai Poin <span class="text-danger">*</span></label>
                            <input type="number" name="points" value="{{ old('points', 15) }}" min="1" max="1000" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori Kegiatan (Opsional)</label>
                        <select name="category_id" class="form-select">
                            <option value="">Umum / Lintas Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" rows="2" class="form-control">{{ old('description') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-emerald"><i class="bi bi-check-lg"></i> Simpan Aturan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Aturan Poin -->
<div class="modal fade" id="editRuleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:14px;">
            <form method="POST" id="editRuleForm" action="">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Ubah Aturan Poin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_rule_name" class="form-label">Nama Aturan <span class="text-danger">*</span></label>
                        <input type="text" id="edit_rule_name" name="name" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="edit_rule_points" class="form-label">Nilai Poin <span class="text-danger">*</span></label>
                            <input type="number" id="edit_rule_points" name="points" min="1" max="1000" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label for="edit_rule_active" class="form-label">Status</label>
                            <select id="edit_rule_active" name="is_active" class="form-select">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label for="edit_rule_desc" class="form-label">Deskripsi</label>
                        <textarea id="edit_rule_desc" name="description" rows="2" class="form-control"></textarea>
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
    const modal = document.getElementById('editRuleModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', (event) => {
        const btn = event.relatedTarget;
        document.getElementById('editRuleForm').setAttribute('action', btn.getAttribute('data-action'));
        document.getElementById('edit_rule_name').value = btn.getAttribute('data-name') || '';
        document.getElementById('edit_rule_points').value = btn.getAttribute('data-points') || '10';
        document.getElementById('edit_rule_desc').value = btn.getAttribute('data-description') || '';
        document.getElementById('edit_rule_active').value = btn.getAttribute('data-active') || '1';
    });
});
</script>
@endpush
