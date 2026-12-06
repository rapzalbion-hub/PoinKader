@props([
    'icon' => 'bi-inbox',
    'title' => 'Belum ada data',
    'description' => 'Data akan muncul di sini setelah tersedia.',
])

<div class="text-center py-5 px-3">
    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:56px;height:56px;background:#F1F5F9;color:#64748B;">
        <i class="bi {{ $icon }} fs-4"></i>
    </div>
    <div class="fw-semibold text-dark">{{ $title }}</div>
    <p class="small text-secondary mb-3">{{ $description }}</p>
    {{ $slot }}
</div>
