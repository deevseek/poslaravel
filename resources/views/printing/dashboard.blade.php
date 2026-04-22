<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Dashboard Percetakan</h2>
                <p class="text-sm text-gray-500">Ringkasan statistik, order terbaru, dan aksi cepat modul percetakan.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('printing.orders.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Buat Pesanan</a>
                <a href="{{ route('printing.production.index') }}" class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700">Produksi</a>
                <a href="{{ route('printing.reports') }}" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Laporan</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            @if (session('success'))<div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif

            <div class="grid gap-4 md:grid-cols-5">
                <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Order Hari Ini</p><p class="text-2xl font-bold">{{ $summary['order_hari_ini'] }}</p></div>
                <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Order Diproses</p><p class="text-2xl font-bold">{{ $summary['order_diproses'] }}</p></div>
                <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Order Selesai</p><p class="text-2xl font-bold">{{ $summary['order_selesai'] }}</p></div>
                <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Belum Lunas</p><p class="text-2xl font-bold">{{ $summary['order_belum_lunas'] }}</p></div>
                <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Omzet</p><p class="text-2xl font-bold">Rp {{ number_format($summary['omzet'],0,',','.') }}</p></div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="rounded-xl border bg-white p-5 lg:col-span-2">
                    <h3 class="font-semibold">Pesanan Terbaru</h3>
                    <ul class="mt-3 space-y-2 text-sm">
                        @forelse($latestOrders as $order)
                            <li class="flex items-center justify-between border-b pb-2"><span>{{ $order->code ?? $order->order_number }} - {{ $order->customer?->name ?? 'Umum' }}</span><a class="text-blue-600" href="{{ route('printing.show',$order) }}">Detail</a></li>
                        @empty
                            <li class="text-gray-500">Belum ada pesanan.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="rounded-xl border bg-white p-5">
                    <h3 class="font-semibold">Order Belum Lunas</h3>
                    <ul class="mt-3 space-y-2 text-sm">
                        @forelse($ordersBelumLunas as $order)
                            <li class="border-b pb-2">{{ $order->code }} • Rp {{ number_format($order->remaining_amount,0,',','.') }}</li>
                        @empty
                            <li class="text-gray-500">Semua order sudah lunas.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold">Order Sedang Diproses</h3>
                <div class="mt-3 grid gap-2 md:grid-cols-3 text-sm">
                    @forelse($ordersDiproses as $order)
                        <a href="{{ route('printing.show', $order) }}" class="rounded-lg border p-3 hover:bg-gray-50">
                            <p class="font-semibold">{{ $order->code }}</p>
                            <p class="text-gray-500">{{ $order->customer?->name ?? 'Umum' }}</p>
                            <p class="text-xs uppercase mt-1">{{ $order->production_status }}</p>
                        </a>
                    @empty
                        <p class="text-gray-500">Tidak ada order diproses.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
