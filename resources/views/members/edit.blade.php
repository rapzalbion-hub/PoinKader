@extends('layouts.app')

@section('title', 'Edit Anggota')
@section('page-title', 'Edit Data Anggota')
@section('page-subtitle', $member->full_name)

@section('content')
<div class="pk-card">
    <div class="pk-card-header">
        <h2 class="h6 mb-0">Perbarui Data Kader</h2>
        <a href="{{ route($routePrefix . '.members.show', $member) }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left"></i> Kembali ke Detail
        </a>
    </div>
    <div class="pk-card-body">
        <form method="POST" action="{{ route($routePrefix . '.members.update', $member) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('members._form', ['member' => $member])

            <div class="mt-4 d-flex gap-2 justify-content-end">
                <a href="{{ route($routePrefix . '.members.show', $member) }}" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-emerald">
                    <i class="bi bi-check-lg"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
