<x-app-layout title="Laporan Percetakan">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Laporan Percetakan</h1>
        <a href="{{ route('printing.index') }}" class="rounded-lg border px-3 py-2 text-sm">Kembali</a>
    </div>
    <form method="GET" class="mb-4 grid grid-cols-2 gap-2 md:w-1/3">
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="rounded-lg border-gray-300 text-sm">
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="rounded-lg border-gray-300 text-sm">
        <button class="col-span-2 rounded-lg bg-gray-900 py-2 text-sm font-semibold text-white">Filter</button>
    </form>
    <div class="grid gap-4 md:grid-cols-4">
        <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Jumlah Pesanan</p><p class="text-2xl font-bold">{{ $orders->count() }}</p></div>
        <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Omzet</p><p class="text-2xl font-bold">Rp {{ number_format($orders->sum('paid_amount'),0,',','.') }}</p></div>
        <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Belum Selesai</p><p class="text-2xl font-bold">{{ $orders->where('production_status','!=','selesai')->count() }}</p></div>
        <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Belum Lunas</p><p class="text-2xl font-bold">{{ $orders->where('payment_status','!=','lunas')->count() }}</p></div>
    </div>
    <div class="mt-6 rounded-xl border bg-white p-5">
        <h3 class="font-semibold">Layanan Paling Sering Dipesan</h3>
        <ul class="mt-2 text-sm space-y-1">@foreach($topServices as $service)<li>{{ $service->product?->name ?? 'Tanpa layanan' }} - {{ number_format($service->total_qty,2) }}</li>@endforeach</ul>
    </div>
</x-app-layout>
