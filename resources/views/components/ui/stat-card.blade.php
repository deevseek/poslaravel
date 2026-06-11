@props(['label' => null, 'value' => null])
<div {{ $attributes->merge(['class' => 'app-stat-card']) }}>
    @if($label)<p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</p>@endif
    @if($value)<p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-slate-100">{{ $value }}</p>@endif
    {{ $slot }}
</div>
