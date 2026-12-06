@extends('layouts.app')

@section('title', 'Tambah Pengurus')
@section('page-title', 'Tambah Akun Pengurus')
@section('page-subtitle', 'Hanya Admin Utama yang dapat membuat akun Pengurus')

@section('content')
<div class="pk-card">
    <div class="pk-card-header">
        <h2 class="h6 mb-0">Formulir Akun Pengurus Baru</h2>
        <a href="{{ route('admin.pengurus.index') }}" class="btn btn-light border btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>
    <div class="pk-card-body">
        <form method="POST" action="{{ route('admin.pengurus.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" class="form-control @error('username') is-invalid @enderror" required>
                    @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-12">
                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                </div>
            </div>
            <div class="mt-4 d-flex justify-content-end gap-2">
                <a href="{{ route('admin.pengurus.index') }}" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-emerald"><i class="bi bi-check-lg"></i> Simpan Pengurus</button>
            </div>
        </form>
    </div>
</div>
@endsection
