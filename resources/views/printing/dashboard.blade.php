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

    @php
        $statusLabels = \App\Models\PrintOrder::PRODUCTION_STATUSES;
        $statusMap = [
            'menunggu' => 'Menunggu',
            'dikerjakan' => 'Sedang Dikerjakan',
            'selesai' => 'Selesai',
        ];
        $statusCounts = collect($statusLabels)
            ->map(fn ($status) => \App\Models\PrintOrder::query()->where('production_status', $status)->count())
            ->values();
        $paymentLabels = \App\Models\PrintOrder::PAYMENT_STATUSES;
        $paymentMap = [
            'belum_bayar' => 'Belum Bayar',
            'dp' => 'DP',
            'lunas' => 'Lunas',
            'piutang' => 'Piutang',
        ];
        $paymentCounts = collect($paymentLabels)
            ->map(fn ($status) => \App\Models\PrintOrder::query()->where('payment_status', $status)->count())
            ->values();
        $totalPaymentOrders = max(1, $paymentCounts->sum());
        $latestOrderDays = collect(range(6, 0))->map(fn ($day) => now()->subDays($day)->translatedFormat('d M'))->values();
        $latestOrderCounts = collect(range(6, 0))->map(
            fn ($day) => $latestOrders->filter(fn ($order) => optional($order->created_at)->isSameDay(now()->subDays($day)))->count()
        )->values();
    @endphp

    <div class="py-8 bg-gradient-to-br from-slate-50 via-indigo-50/50 to-cyan-50/40">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            @if (session('success'))<div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif

            <div class="grid gap-4 md:grid-cols-5">
                <div class="rounded-2xl border border-white/60 bg-white/90 p-4 shadow-sm backdrop-blur"><p class="text-xs text-gray-500">Order Hari Ini</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['order_hari_ini'] }}</p></div>
                <div class="rounded-2xl border border-white/60 bg-white/90 p-4 shadow-sm backdrop-blur"><p class="text-xs text-gray-500">Order Diproses</p><p class="mt-1 text-2xl font-bold text-indigo-700">{{ $summary['order_diproses'] }}</p></div>
                <div class="rounded-2xl border border-white/60 bg-white/90 p-4 shadow-sm backdrop-blur"><p class="text-xs text-gray-500">Order Selesai</p><p class="mt-1 text-2xl font-bold text-emerald-700">{{ $summary['order_selesai'] }}</p></div>
                <div class="rounded-2xl border border-white/60 bg-white/90 p-4 shadow-sm backdrop-blur"><p class="text-xs text-gray-500">Belum Lunas</p><p class="mt-1 text-2xl font-bold text-amber-700">{{ $summary['order_belum_lunas'] }}</p></div>
                <div class="rounded-2xl border border-white/60 bg-white/90 p-4 shadow-sm backdrop-blur"><p class="text-xs text-gray-500">Omzet</p><p class="mt-1 text-2xl font-bold text-cyan-700">Rp {{ number_format($summary['omzet'],0,',','.') }}</p></div>
            </div>

            <div class="grid gap-6 xl:grid-cols-5">
                <div class="rounded-2xl border bg-white p-5 xl:col-span-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-semibold text-slate-900">Grafik Tren Order 7 Hari</h3>
                        <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700">Realtime Insight</span>
                    </div>
                    <div class="h-64">
                        <canvas id="printingTrendChart" class="h-full w-full"></canvas>
                    </div>
                </div>
                <div class="rounded-2xl border bg-white p-5 xl:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-semibold text-slate-900">Matriks Status Produksi</h3>
                        <span class="text-xs text-gray-500">Sebaran order aktif</span>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @foreach ($statusLabels as $idx => $status)
                            @php
                                $count = $statusCounts[$idx];
                                $intensity = min(95, 25 + ($count * 12));
                            @endphp
                            <div class="rounded-xl border p-3" style="background: linear-gradient(135deg, hsl(234 89% {{ $intensity }}% / 0.15), hsl(188 94% {{ $intensity }}% / 0.2));">
                                <p class="text-xs text-gray-600">{{ $statusMap[$status] }}</p>
                                <p class="mt-1 text-xl font-bold text-slate-900">{{ $count }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <div class="mb-3 flex items-center justify-between">
                            <h4 class="text-sm font-semibold text-slate-800">Matriks Pembayaran (Lingkaran)</h4>
                            <span class="text-xs text-gray-500">Distribusi status bayar</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach ($paymentLabels as $idx => $payStatus)
                                @php
                                    $count = $paymentCounts[$idx];
                                    $percent = round(($count / $totalPaymentOrders) * 100);
                                    $ringColor = match ($payStatus) {
                                        'lunas' => '#10b981',
                                        'dp' => '#f59e0b',
                                        'piutang' => '#ef4444',
                                        default => '#6366f1',
                                    };
                                @endphp
                                <div class="flex flex-col items-center rounded-xl bg-slate-50/70 p-3">
                                    <div class="relative flex h-20 w-20 items-center justify-center rounded-full border-[6px] border-slate-200 bg-white shadow-sm"
                                         style="background: conic-gradient({{ $ringColor }} {{ $percent }}%, #e2e8f0 0);">
                                        <div class="flex h-14 w-14 items-center justify-center rounded-full bg-white text-sm font-bold text-slate-800">{{ $percent }}%</div>
                                    </div>
                                    <p class="mt-2 text-xs text-slate-600">{{ $paymentMap[$payStatus] }}</p>
                                    <p class="text-sm font-semibold text-slate-900">{{ $count }} order</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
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

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const trendCtx = document.getElementById('printingTrendChart');
            if (!trendCtx || typeof Chart === 'undefined') return;

            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: @json($latestOrderDays),
                    datasets: [{
                        label: 'Order',
                        data: @json($latestOrderCounts),
                        borderColor: '#4f46e5',
                        backgroundColor: 'rgba(79, 70, 229, 0.12)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {legend: {display: false}},
                    scales: {
                        y: {beginAtZero: true, ticks: {precision: 0}, grid: {color: 'rgba(15, 23, 42, 0.08)'}},
                        x: {grid: {display: false}}
                    }
                }
            });
        });
    </script>
</x-app-layout>
