@props([
    'title' => null,
    'subtitle' => null,
    'tableClass' => '',
])

<div class="pk-card overflow-hidden">
    @if($title || isset($actions))
        <div class="pk-card-header">
            <div class="min-w-0">
                @if($title)
                    <h2 class="h6 mb-0">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <div class="small text-secondary mt-1">{{ $subtitle }}</div>
                @endif
            </div>
            @isset($actions)
                <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    @isset($filters)
        <div class="px-3 py-3 border-bottom bg-light bg-opacity-50">
            {{ $filters }}
        </div>
    @endisset

    @isset($mobileContent)
        <div class="pk-data-table-mobile-content d-lg-none">
            {{ $mobileContent }}
        </div>
    @endisset

    <div class="table-responsive {{ $tableClass }}">
        <table class="table pk-table pk-responsive-table" role="table">
            {{ $slot }}
        </table>
    </div>

    @isset($footer)
        <div class="px-3 py-3 border-top bg-white pk-table-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            {{ $footer }}
        </div>
    @endisset
</div>
