@extends('layouts.app')

@section('title', 'Kategori Kegiatan')
@section('page-title', 'Kategori Kegiatan')
@section('page-subtitle', 'Kelola kategori agenda IPNU & IPPNU Desa Nglarangan')

@section('content')
<x-data-table title="Daftar Kategori Kegiatan" subtitle="Kelompok agenda yang digunakan pada kegiatan dan aturan poin">
    <x-slot:actions>
        <button type="button" class="btn btn-emerald btn-sm" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
            <i class="bi bi-plus-lg"></i> Tambah Kategori
        </button>
    </x-slot:actions>

    <thead>
        <tr>
            <th style="width:52px;">No</th>
            <th>Nama Kategori</th>
            <th>Deskripsi</th>
            <th class="text-center">Jumlah Kegiatan</th>
            <th>Status</th>
            <th class="pk-col-actions">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($categories as $index => $category)
            <tr>
                <td class="text-secondary small">{{ $index + 1 }}</td>
                <td class="pk-col-nowrap">
                    <div class="fw-semibold text-dark">{{ $category->name }}</div>
                    <div class="small text-secondary"><code>{{ $category->slug }}</code></div>
                </td>
                <td class="pk-col-wrap small text-secondary">{{ $category->description ?: '-' }}</td>
                <td class="text-center pk-col-nowrap">
                    <span class="pk-badge pk-badge-secondary">{{ $category->activities_count }} kegiatan</span>
                </td>
                <td class="pk-col-nowrap">
                    @if($category->is_active)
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
                        data-bs-target="#editCategoryModal"
                        data-action="{{ route('admin.categories.update', $category) }}"
                        data-name="{{ $category->name }}"
                        data-description="{{ $category->description }}"
                        data-active="{{ $category->is_active ? '1' : '0' }}"
                    >
                        <i class="bi bi-pencil"></i> Edit
                    </button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6"><x-empty-state icon="bi-tags" title="Belum ada kategori" /></td>
            </tr>
        @endforelse
    </tbody>
</x-data-table>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="createCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:14px;">
            <form method="POST" action="{{ route('admin.categories.store') }}">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Tambah Kategori Kegiatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="create_cat_name" class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" id="create_cat_name" name="name" value="{{ old('name') }}" class="form-control" required>
                    </div>
                    <div class="mb-0">
                        <label for="create_cat_desc" class="form-label">Deskripsi</label>
                        <textarea id="create_cat_desc" name="description" rows="3" class="form-control">{{ old('description') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-emerald"><i class="bi bi-check-lg"></i> Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Kategori -->
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:14px;">
            <form method="POST" id="editCategoryForm" action="">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Edit Kategori Kegiatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_cat_name" class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" id="edit_cat_name" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_cat_desc" class="form-label">Deskripsi</label>
                        <textarea id="edit_cat_desc" name="description" rows="3" class="form-control"></textarea>
                    </div>
                    <div class="mb-0">
                        <label for="edit_cat_active" class="form-label">Status</label>
                        <select id="edit_cat_active" name="is_active" class="form-select">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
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
    const modal = document.getElementById('editCategoryModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', (event) => {
        const btn = event.relatedTarget;
        document.getElementById('editCategoryForm').setAttribute('action', btn.getAttribute('data-action'));
        document.getElementById('edit_cat_name').value = btn.getAttribute('data-name') || '';
        document.getElementById('edit_cat_desc').value = btn.getAttribute('data-description') || '';
        document.getElementById('edit_cat_active').value = btn.getAttribute('data-active') || '1';
    });
});
</script>
@endpush
