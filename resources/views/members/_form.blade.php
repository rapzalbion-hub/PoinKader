@php
    $isEdit = isset($member);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="full_name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
        <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $member->full_name ?? '') }}" class="form-control @error('full_name') is-invalid @enderror" required>
        @error('full_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="member_code" class="form-label">Nomor Identitas Anggota (NIA / NISN / NIM)</label>
        <input type="text" id="member_code" name="member_code" value="{{ old('member_code', $member->member_code ?? '') }}" class="form-control @error('member_code') is-invalid @enderror" placeholder="Opsional, harus unik jika diisi">
        @error('member_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="organization" class="form-label">Organisasi <span class="text-danger">*</span></label>
        <select id="organization" name="organization" class="form-select @error('organization') is-invalid @enderror" required>
            <option value="">-- Pilih Organisasi --</option>
            <option value="IPNU" @selected(old('organization', $member->organization->value ?? '') === 'IPNU')>IPNU (Pelajar Putra NU)</option>
            <option value="IPPNU" @selected(old('organization', $member->organization->value ?? '') === 'IPPNU')>IPPNU (Pelajar Putri NU)</option>
        </select>
        @error('organization') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="joined_at" class="form-label">Tanggal Bergabung <span class="text-danger">*</span></label>
        <input type="date" id="joined_at" name="joined_at" value="{{ old('joined_at', isset($member) ? $member->joined_at->format('Y-m-d') : now()->format('Y-m-d')) }}" class="form-control @error('joined_at') is-invalid @enderror" required>
        @error('joined_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="phone" class="form-label">Nomor HP / WhatsApp</label>
        <input type="text" id="phone" name="phone" value="{{ old('phone', $member->phone ?? '') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="08xxxxxxxxxx">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="address" class="form-label">Alamat</label>
        <textarea id="address" name="address" rows="2" class="form-control @error('address') is-invalid @enderror" placeholder="Contoh: Desa Nglarangan RT 02 / RW 01">{{ old('address', $member->address ?? '') }}</textarea>
        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12"><hr class="my-1"></div>

    <div class="col-md-6">
        <label for="username" class="form-label">Username Login <span class="text-danger">*</span></label>
        <input type="text" id="username" name="username" value="{{ old('username', $member->user->username ?? '') }}" class="form-control @error('username') is-invalid @enderror" required>
        @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
        <input type="email" id="email" name="email" value="{{ old('email', $member->user->email ?? '') }}" class="form-control @error('email') is-invalid @enderror" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="password" class="form-label">
            Password {!! $isEdit ? '<span class="text-secondary fw-normal">(Kosongkan jika tidak diubah)</span>' : '<span class="text-danger">*</span>' !!}
        </label>
        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" {{ $isEdit ? '' : 'required' }} placeholder="Minimal 8 karakter">
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" {{ $isEdit ? '' : 'required' }}>
    </div>

    <div class="col-md-6">
        <label for="photo" class="form-label">Foto Profil (JPG/PNG/WebP, maks 2 MB)</label>
        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control @error('photo') is-invalid @enderror">
        @error('photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
