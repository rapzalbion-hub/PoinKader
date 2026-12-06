@props([
    'type' => 'secondary',
    'icon' => null,
])

<span {{ $attributes->merge(['class' => "pk-badge pk-badge-{$type}"]) }}>
    @if($icon)
        <i class="bi {{ $icon }}"></i>
    @endif
    {{ $slot }}
</span>
