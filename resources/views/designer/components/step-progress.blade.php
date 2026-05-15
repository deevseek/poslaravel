@php($currentStep = $currentStep ?? 1)
<div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
  <ol class="grid grid-cols-2 md:grid-cols-4 gap-3">
    @foreach($steps as $i => $step)
      @php($idx = $i+1)
      @php($active = $idx <= $currentStep)
      <li class="flex items-center gap-3">
        <span class="h-8 w-8 shrink-0 rounded-full border flex items-center justify-center text-sm font-semibold {{ $active ? 'bg-blue-600 border-blue-600 text-white' : 'bg-slate-100 border-slate-300 text-slate-500' }}">{{ $idx }}</span>
        <span class="text-sm font-medium {{ $active ? 'text-blue-700' : 'text-slate-500' }}">{{ $step }}</span>
      </li>
    @endforeach
  </ol>
</div>
