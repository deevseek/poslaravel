<section class="rounded-2xl border border-slate-200 bg-white p-5 md:p-6 shadow-sm space-y-4">
  <div>
    <h3 class="font-semibold text-slate-900">{{ $title }}</h3>
    @isset($helper)
      <p class="text-xs text-slate-500 mt-1">{{ $helper }}</p>
    @endisset
  </div>
  {{ $slot }}
</section>
