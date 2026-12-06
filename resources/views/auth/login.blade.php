@extends('layouts.guest')

@section('title', 'Masuk — POIN KADER')

@section('content')
<div class="min-vh-100 d-flex align-items-center py-5" style="background-color:var(--pk-bg);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-5">
                <div class="text-center mb-4">
                    <a href="{{ route('landing') }}" class="d-inline-flex align-items-center justify-content-center bg-white border rounded-4 p-2 shadow-sm text-decoration-none mb-2" style="width:88px;height:96px;">
                        <img src="{{ asset('images/logo-ipnu-ippnu-nglarangan.webp') }}" alt="Logo Resmi IPNU & IPPNU Desa Nglarangan" class="w-100 h-100" style="object-fit:contain;">
                    </a>
                    <h1 class="h4 mb-1" style="color:var(--pk-primary-dark);">POIN KADER</h1>
                    <p class="small text-secondary mb-0">IPNU &amp; IPPNU Desa Nglarangan</p>
                </div>

                <div class="pk-card p-4 p-sm-5 shadow-sm">
                    <h2 class="h5 mb-1">Masuk ke Akun Anda</h2>
                    <p class="small text-secondary mb-4">Gunakan username atau email yang telah didaftarkan oleh Pengurus / Admin Utama.</p>

                    @if($errors->any())
                        <div class="alert alert-danger d-flex align-items-start gap-2 small py-2 px-3 rounded-3" role="alert">
                            <i class="bi bi-exclamation-circle-fill mt-1"></i>
                            <div>{{ $errors->first() }}</div>
                        </div>
                    @endif

                    @if(session('status'))
                        <div class="alert alert-success small py-2 px-3 rounded-3" role="alert">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="login" class="form-label">Username atau Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-secondary"><i class="bi bi-person"></i></span>
                                <input
                                    type="text"
                                    id="login"
                                    name="login"
                                    value="{{ old('login') }}"
                                    class="form-control @error('login') is-invalid @enderror"
                                    placeholder="Masukkan username atau email"
                                    autocomplete="username"
                                    required
                                    autofocus
                                >
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-secondary"><i class="bi bi-lock"></i></span>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control @error('password') is-invalid @enderror"
                                    placeholder="Masukkan password"
                                    autocomplete="current-password"
                                    required
                                >
                                <button type="button" class="btn btn-outline-secondary" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                                <label class="form-check-label small text-secondary" for="remember">Ingat saya</label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-emerald w-100 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right"></i> Masuk Sekarang
                        </button>
                    </form>

                    <div class="mt-4 pt-3 border-top text-center">
                        <p class="small text-secondary mb-2">
                            Belum memiliki akun? Hubungi Pengurus atau Admin Utama IPNU–IPPNU Desa Nglarangan.
                        </p>
                        <a href="{{ route('landing') }}" class="small fw-medium text-decoration-none" style="color:var(--pk-primary);">
                            <i class="bi bi-arrow-left"></i> Kembali ke Beranda
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
