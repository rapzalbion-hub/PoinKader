@php
    $flashMap = [
        'success' => ['bg' => 'text-bg-success', 'icon' => 'bi-check-circle-fill', 'title' => 'Berhasil'],
        'status'  => ['bg' => 'text-bg-primary', 'icon' => 'bi-info-circle-fill', 'title' => 'Informasi'],
        'warning' => ['bg' => 'text-bg-warning', 'icon' => 'bi-exclamation-triangle-fill', 'title' => 'Perhatian'],
        'error'   => ['bg' => 'text-bg-danger', 'icon' => 'bi-x-circle-fill', 'title' => 'Terjadi Kesalahan'],
    ];
@endphp

<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
    @foreach($flashMap as $key => $meta)
        @if(session($key))
            <div class="toast pk-auto-toast border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex align-items-center {{ $meta['bg'] }} rounded-3 p-1">
                    <div class="toast-body d-flex align-items-center gap-2">
                        <i class="bi {{ $meta['icon'] }} fs-5"></i>
                        <span>{{ session($key) }}</span>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
                </div>
            </div>
        @endif
    @endforeach
</div>
