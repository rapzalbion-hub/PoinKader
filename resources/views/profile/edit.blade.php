@extends('layouts.app')

@section('title', 'Profil & Keamanan')
@section('page-title', 'Profil & Ubah Password')
@section('page-subtitle', 'Kelola informasi akun pribadi Anda')

@section('content')
@php
    $profileUpdateRoute = match ($user->role->value) {
        'admin_utama' => 'admin.profile.update',
        'pengurus' => 'pengurus.profile.update',
        default => 'anggota.profile.update',
    };
@endphp

<div class="row g-4">
    <div class="col-lg-7">
        <div class="pk-card">
            <div class="pk-card-header">
                <h2 class="h6 mb-0">Informasi Profil</h2>
                <span class="pk-badge pk-badge-emerald">{{ $user->role->label() }}</span>
            </div>
            <div class="pk-card-body">
                <form method="POST" action="{{ route($profileUpdateRoute) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Username</label>
                            <input type="text" value="{{ $user->username }}" class="form-control bg-light" disabled>
                        </div>
                        <div class="col-md-6">
                            <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        @if($member)
                            <div class="col-md-6">
                                <label class="form-label">Organisasi</label>
                                <input type="text" value="{{ $member->organization->value }} — {{ $member->organization->fullName() }}" class="form-control bg-light" disabled>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Nomor HP / WhatsApp</label>
                                <input type="text" id="phone" name="phone" value="{{ old('phone', $member->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label">Alamat</label>
                                <textarea id="address" name="address" rows="2" class="form-control @error('address') is-invalid @enderror">{{ old('address', $member->address) }}</textarea>
                                @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label for="photo" class="form-label">Perbarui Foto Profil (JPG/PNG/WebP, maks 2 MB)</label>
                                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control @error('photo') is-invalid @enderror">
                                @error('photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 d-flex justify-content-end">
                        <button type="submit" class="btn btn-emerald">
                            <i class="bi bi-check-lg"></i> Simpan Profil
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5 d-grid gap-4 align-content-start">
        <div class="pk-card">
            <div class="pk-card-header">
                <h2 class="h6 mb-0">Ubah Password</h2>
            </div>
            <div class="pk-card-body">
                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Password Saat Ini <span class="text-danger">*</span></label>
                        <input type="password" id="current_password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                        @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">Password Baru <span class="text-danger">*</span></label>
                        <input type="password" id="new_password" name="password" class="form-control @error('password') is-invalid @enderror" required placeholder="Minimal 8 karakter">
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="new_password_confirmation" class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                        <input type="password" id="new_password_confirmation" name="password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-outline-emerald w-100">
                        <i class="bi bi-shield-lock"></i> Perbarui Password
                    </button>
                </form>
            </div>
        </div>

        @if($member)
            <div class="pk-card">
                <div class="pk-card-header">
                    <h2 class="h6 mb-0">Badge Saya ({{ $member->badges->count() }})</h2>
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
                        <div class="small text-secondary">Belum ada badge yang diperoleh.</div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
