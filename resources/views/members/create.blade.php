@extends('layouts.app')

@section('title', 'Tambah Anggota')
@section('page-title', 'Tambah Anggota Baru')
@section('page-subtitle', 'Buat akun dan profil kader IPNU / IPPNU Desa Nglarangan')

@section('content')
<div class="pk-card">
    <div class="pk-card-header">
        <h2 class="h6 mb-0">Formulir Pendaftaran Kader</h2>
        <a href="{{ route($routePrefix . '.members.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>
    <div class="pk-card-body">
        <form method="POST" action="{{ route($routePrefix . '.members.store') }}" enctype="multipart/form-data">
            @csrf
            @include('members._form')

            <div class="mt-4 d-flex gap-2 justify-content-end">
                <a href="{{ route($routePrefix . '.members.index') }}" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-emerald">
                    <i class="bi bi-check-lg"></i> Simpan Anggota
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
