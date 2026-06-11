@props(['variant' => 'primary', 'type' => 'button'])
@php($class = match($variant) { 'secondary' => 'app-btn-secondary', 'danger' => 'app-btn-danger', 'ghost' => 'app-btn-ghost', default => 'app-btn-primary' })
<button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
