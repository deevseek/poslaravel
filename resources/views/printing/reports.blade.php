<x-app-layout title="Laporan Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Laporan Percetakan</h1>
            <p class="text-sm text-gray-600">Ringkasan performa order, omzet, dan layanan terlaris.</p>
        </div>
        <a href="{{ route('printing.index') }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Kembali</a>
    </div>

    <form method="GET" class="mb-5 grid gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:max-w-xl md:grid-cols-2">
        <div>
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Dari Tanggal</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="w-full rounded-lg border-gray-300 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Sampai Tanggal</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}" class="w-full rounded-lg border-gray-300 text-sm">
        </div>
        <button class="md:col-span-2 rounded-lg bg-gray-900 py-2 text-sm font-semibold text-white">Terapkan Filter</button>
    </form>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Jumlah Pesanan</p><p class="mt-1 text-2xl font-bold text-gray-900">{{ $orders->count() }}</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Omzet</p><p class="mt-1 text-2xl font-bold text-gray-900">Rp {{ number_format($orders->sum('paid_amount'),0,',','.') }}</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Belum Selesai</p><p class="mt-1 text-2xl font-bold text-gray-900">{{ $orders->where('production_status','!=','selesai')->count() }}</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Belum Lunas</p><p class="mt-1 text-2xl font-bold text-gray-900">{{ $orders->where('payment_status','!=','lunas')->count() }}</p></div>
    </div>

    <div class="mt-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-semibold text-gray-900">Layanan Paling Sering Dipesan</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse($topServices as $service)
                <li class="flex items-center justify-between rounded-lg border border-gray-100 bg-gray-50 px-3 py-2">
                    <span class="text-gray-700">{{ $service->product?->name ?? 'Tanpa layanan' }}</span>
                    <span class="font-semibold text-gray-900">{{ number_format($service->total_qty,2) }}</span>
                </li>
            @empty
                <li class="text-gray-500">Belum ada data layanan pada rentang tanggal ini.</li>
            @endforelse
        </ul>
    </div>
</x-app-layout>
