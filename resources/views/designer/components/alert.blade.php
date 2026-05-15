@props(['type' => 'warning', 'message' => ''])
@php($map = ['warning'=>'bg-amber-50 border-amber-200 text-amber-800','danger'=>'bg-red-50 border-red-200 text-red-700','success'=>'bg-emerald-50 border-emerald-200 text-emerald-700'])
<div class="rounded-xl border px-3 py-2 text-sm {{ $map[$type] ?? $map['warning'] }}">{{ $message }}</div>
