@props([
    'label',
    'value',
    'icon' => 'bi-bar-chart-fill',
    'variant' => 'emerald',
    'subtitle' => null,
])

<div class="pk-stat-card">
    <div class="d-flex align-items-start justify-content-between gap-3">
        <div class="min-w-0">
            <div class="small fw-semibold text-secondary text-uppercase" style="letter-spacing:0.04em;font-size:0.74rem;">
                {{ $label }}
            </div>
            <div class="fs-3 fw-bold mt-1" style="color:var(--pk-heading);line-height:1.15;">
                {{ $value }}
            </div>
            @if($subtitle)
                <div class="small text-secondary mt-1">{{ $subtitle }}</div>
            @endif
        </div>
        <div class="pk-stat-icon pk-icon-{{ $variant }}">
            <i class="bi {{ $icon }}"></i>
        </div>
    </div>
</div>
