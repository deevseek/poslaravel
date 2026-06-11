@props(['title' => null, 'subtitle' => null, 'icon' => null])

<div {{ $attributes->merge(['class' => 'app-page-header flex-col items-start sm:flex-row sm:items-center']) }}>
    <div class="flex items-center gap-3">
        @if($icon)
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-sm">
                <i class="{{ $icon }}"></i>
            </div>
        @endif
        <div>
            @if($title)<h1 class="app-page-title">{{ $title }}</h1>@endif
            @if($subtitle)<p class="app-page-subtitle">{{ $subtitle }}</p>@endif
        </div>
    </div>
    @isset($actions)
        <div class="flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
