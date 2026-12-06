@extends('layouts.app')

@section('title', 'Buat Kegiatan')
@section('page-title', 'Buat Kegiatan Baru')
@section('page-subtitle', 'Jadwalkan kegiatan untuk kader IPNU, IPPNU, atau Gabungan')

@section('content')
<div class="pk-card">
    <div class="pk-card-header">
        <h2 class="h6 mb-0">Formulir Kegiatan Baru</h2>
        <a href="{{ route($routePrefix . '.activities.index') }}" class="btn btn-light border btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>
    <div class="pk-card-body">
        <form method="POST" action="{{ route($routePrefix . '.activities.store') }}" enctype="multipart/form-data">
            @csrf
            @include('activities._form')
            <div class="mt-4 d-flex justify-content-end gap-2">
                <a href="{{ route($routePrefix . '.activities.index') }}" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-emerald"><i class="bi bi-check-lg"></i> Simpan Kegiatan</button>
            </div>
        </form>
    </div>
</div>
@endsection
