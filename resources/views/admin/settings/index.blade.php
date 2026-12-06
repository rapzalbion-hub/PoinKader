@extends('layouts.app')

@section('title', 'Pengaturan Aplikasi')
@section('page-title', 'Pengaturan Aplikasi')
@section('page-subtitle', 'Konfigurasi identitas dan parameter umum POIN KADER — Khusus Admin Utama')

@section('content')
<div class="pk-card">
    <div class="pk-card-header">
        <h2 class="h6 mb-0">Konfigurasi Sistem</h2>
    </div>
    <div class="pk-card-body">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                @foreach($settings as $setting)
                    <div class="col-md-6">
                        <label for="setting_{{ $setting->key }}" class="form-label">
                            {{ $setting->description ?? $setting->key }}
                            <code class="ms-1 small text-secondary">{{ $setting->key }}</code>
                        </label>
                        <input
                            type="text"
                            id="setting_{{ $setting->key }}"
                            name="settings[{{ $setting->key }}]"
                            value="{{ old('settings.' . $setting->key, $setting->value) }}"
                            class="form-control"
                        >
                    </div>
                @endforeach
            </div>

            <div class="mt-4 d-flex justify-content-end">
                <button type="submit" class="btn btn-emerald">
                    <i class="bi bi-check-lg"></i> Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
