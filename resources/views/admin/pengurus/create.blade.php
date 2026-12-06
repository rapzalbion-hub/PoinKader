@extends('layouts.app')

@section('title', 'Jadikan Anggota Sebagai Pengurus')
@section('page-title', 'Tambah Pengurus dari Data Anggota')
@section('page-subtitle', 'Khusus Admin Utama — Pilih anggota aktif untuk dijadikan Pengurus')

@section('content')
<div class="pk-card">
    <div class="pk-card-header">
        <div>
            <h2 class="h6 mb-0">Pilih Anggota untuk Dijadikan Pengurus</h2>
            <div class="small text-secondary">Username, email, dan password akun anggota akan tetap digunakan untuk login sebagai Pengurus</div>
        </div>
        <a href="{{ route('admin.pengurus.index') }}" class="btn btn-light border btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>
    <div class="pk-card-body">
        @if($eligibleMembers->isEmpty())
            <x-empty-state
                icon="bi-people"
                title="Belum ada anggota aktif yang tersedia"
                description="Semua anggota aktif sudah menjadi Pengurus atau belum ada data anggota. Tambahkan anggota terlebih dahulu."
            >
                <a href="{{ route('admin.members.create') }}" class="btn btn-emerald btn-sm">
                    <i class="bi bi-person-plus-fill"></i> Tambah Anggota
                </a>
            </x-empty-state>
        @else
            <form method="POST" action="{{ route('admin.pengurus.store') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="member_filter" class="form-label">Filter Nama / ID Anggota</label>
                        <input type="text" id="member_filter" class="form-control" placeholder="Ketik nama atau ID anggota...">
                    </div>

                    <div class="col-md-7">
                        <label for="member_id" class="form-label">Pilih Anggota <span class="text-danger">*</span></label>
                        <select id="member_id" name="member_id" class="form-select @error('member_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Anggota Aktif --</option>
                            @foreach($eligibleMembers as $member)
                                <option
                                    value="{{ $member->id }}"
                                    data-name="{{ $member->full_name }}"
                                    data-code="{{ $member->member_code ?? '-' }}"
                                    data-org="{{ $member->organization->value }}"
                                    data-username="{{ $member->user->username }}"
                                    data-email="{{ $member->user->email }}"
                                    data-phone="{{ $member->phone ?? '-' }}"
                                    @selected((string) old('member_id') === (string) $member->id)
                                >
                                    {{ $member->full_name }} ({{ $member->organization->value }} &middot; {{ $member->member_code ?? $member->user->username }})
                                </option>
                            @endforeach
                        </select>
                        @error('member_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <!-- Preview Data Anggota Terpilih -->
                <div id="selectedMemberPreview" class="mt-4 p-3 rounded-3 border bg-light d-none">
                    <div class="small fw-semibold text-uppercase text-secondary mb-2" style="letter-spacing:0.04em;">Ringkasan Data Anggota Terpilih</div>
                    <div class="row g-2 small">
                        <div class="col-sm-6 col-md-4"><span class="text-secondary">Nama:</span> <strong class="text-dark" id="prevName">-</strong></div>
                        <div class="col-sm-6 col-md-4"><span class="text-secondary">ID Anggota:</span> <strong class="font-monospace text-dark" id="prevCode">-</strong></div>
                        <div class="col-sm-6 col-md-4"><span class="text-secondary">Organisasi:</span> <strong class="text-dark" id="prevOrg">-</strong></div>
                        <div class="col-sm-6 col-md-4"><span class="text-secondary">Username:</span> <strong class="font-monospace text-dark" id="prevUsername">-</strong></div>
                        <div class="col-sm-6 col-md-4"><span class="text-secondary">Email:</span> <strong class="text-dark" id="prevEmail">-</strong></div>
                        <div class="col-sm-6 col-md-4"><span class="text-secondary">No. WA:</span> <strong class="text-dark" id="prevPhone">-</strong></div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.pengurus.index') }}" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn btn-emerald">
                        <i class="bi bi-person-check-fill"></i> Jadikan Pengurus
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterInput = document.getElementById('member_filter');
    const selectEl = document.getElementById('member_id');
    const previewBox = document.getElementById('selectedMemberPreview');

    if (!selectEl) return;

    const allOptions = Array.from(selectEl.options).slice(1);

    const updatePreview = () => {
        const opt = selectEl.options[selectEl.selectedIndex];
        if (!opt || !opt.value) {
            previewBox?.classList.add('d-none');
            return;
        }
        document.getElementById('prevName').textContent = opt.dataset.name || '-';
        document.getElementById('prevCode').textContent = opt.dataset.code || '-';
        document.getElementById('prevOrg').textContent = opt.dataset.org || '-';
        document.getElementById('prevUsername').textContent = '@' + (opt.dataset.username || '-');
        document.getElementById('prevEmail').textContent = opt.dataset.email || '-';
        document.getElementById('prevPhone').textContent = opt.dataset.phone || '-';
        previewBox?.classList.remove('d-none');
    };

    filterInput?.addEventListener('input', () => {
        const keyword = filterInput.value.trim().toLowerCase();
        const currentValue = selectEl.value;

        while (selectEl.options.length > 1) {
            selectEl.remove(1);
        }

        allOptions.forEach((opt) => {
            if (!keyword || opt.text.toLowerCase().includes(keyword)) {
                selectEl.add(opt.cloneNode(true));
            }
        });

        selectEl.value = currentValue;
        updatePreview();
    });

    selectEl.addEventListener('change', updatePreview);
    updatePreview();
});
</script>
@endpush
