@extends('layouts.app')

@section('title', 'Edit Kegiatan')
@section('page-title', 'Edit Kegiatan')
@section('page-subtitle', $activity->title)

@section('content')
<div class="pk-card">
    <div class="pk-card-header">
        <h2 class="h6 mb-0">Perbarui Detail Kegiatan</h2>
        <a href="{{ route($routePrefix . '.activities.show', $activity) }}" class="btn btn-light border btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>
    <div class="pk-card-body">
        <form method="POST" action="{{ route($routePrefix . '.activities.update', $activity) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('activities._form', ['activity' => $activity])
            <div class="mt-4 d-flex justify-content-end gap-2">
                <a href="{{ route($routePrefix . '.activities.show', $activity) }}" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-emerald"><i class="bi bi-check-lg"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
