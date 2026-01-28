@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge([
    'class' => 'block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm transition focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-60 disabled:cursor-not-allowed disabled:bg-slate-100',
]) !!}>
