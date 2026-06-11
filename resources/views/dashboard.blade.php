<x-app-layout title="Dashboard">
@php
    $formatCurrency = fn($v) => 'Rp ' . number_format((float)$v,0,',','.');
    $firstName = explode(' ', trim(auth()->user()?->name ?? 'User'))[0] ?? 'User';
    $storeName = \App\Models\Setting::getValue(\App\Models\Setting::STORE_NAME, config('app.name'));
    $quickMenus = [
        ['label' => 'Point of Sales', 'icon' => 'fa-cart-shopping', 'route' => 'pos.index', 'color' => 'from-indigo-500 to-blue-600'],
        ['label' => 'Services', 'icon' => 'fa-screwdriver-wrench', 'route' => 'services.index', 'color' => 'from-blue-500 to-cyan-500'],
        ['label' => 'Pembelian', 'icon' => 'fa-sack-dollar', 'route' => 'purchases.index', 'color' => 'from-emerald-400 to-teal-500'],
        ['label' => 'Pengaturan', 'icon' => 'fa-gear', 'route' => 'settings.index', 'color' => 'from-slate-400 to-slate-600'],
        ['label' => 'Customers', 'icon' => 'fa-users', 'route' => 'customers.index', 'color' => 'from-orange-400 to-amber-500'],
        ['label' => 'Kategori', 'icon' => 'fa-tags', 'route' => 'categories.index', 'color' => 'from-violet-500 to-purple-600'],
        ['label' => 'Stock', 'icon' => 'fa-chart-column', 'route' => 'stock-movements.index', 'color' => 'from-amber-400 to-orange-500'],
        ['label' => 'Absen', 'icon' => 'fa-calendar-check', 'route' => 'attendances.index', 'color' => 'from-cyan-400 to-sky-500'],
        ['label' => 'Suppliers', 'icon' => 'fa-truck-field', 'route' => 'suppliers.index', 'color' => 'from-blue-300 to-indigo-400'],
        ['label' => 'Riwayat', 'icon' => 'fa-clock-rotate-left', 'route' => 'transactions.index', 'color' => 'from-lime-400 to-green-500'],
        ['label' => 'Keuangan', 'icon' => 'fa-wallet', 'route' => 'finances.index', 'color' => 'from-teal-500 to-cyan-600'],
        ['label' => 'Pengguna', 'icon' => 'fa-user-shield', 'route' => 'users.index', 'color' => 'from-orange-500 to-red-500'],
    ];
@endphp

<div class="space-y-8">
    <div class="-m-4 md:hidden">
        <div class="mobile-dashboard min-h-screen bg-slate-100 pb-20">
            <div class="rounded-b-[2rem] bg-gradient-to-br from-slate-950 via-blue-900 to-indigo-900 px-4 pb-5 pt-4 text-white shadow-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-blue-100">{{ $storeName }}</p>
                        <p class="text-[11px] text-blue-200">Komputer & Service</p>
                    </div>
                    <button type="button" class="rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold text-blue-100">Mode Gelap 🌙</button>
                </div>
                <div class="mt-5">
                    <p class="text-lg font-semibold">Halo, {{ $firstName }},</p>
                    <p class="text-xs text-blue-100">{{ now()->translatedFormat('l, d M Y') }}</p>
                </div>
                <div class="mt-3 rounded-xl bg-white px-3 py-2 text-slate-500 shadow-lg">
                    <div class="flex items-center justify-between text-sm">
                        <span><i class="fa-solid fa-magnifying-glass mr-2 text-slate-400"></i>Cari di sini...</span>
                        <i class="fa-solid fa-expand text-slate-400"></i>
                    </div>
                </div>
            </div>

            <div class="mobile-dashboard-menus px-3 pt-3">
                <div class="grid grid-cols-4 gap-2">
                    @foreach($quickMenus as $menu)
                        @php
                            $canAccess = Route::has($menu['route']);
                        @endphp
                        <a href="{{ $canAccess ? route($menu['route']) : '#' }}" class="rounded-xl bg-white p-2 text-center shadow-sm ring-1 ring-slate-200">
                            <span class="mx-auto mb-1 flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br {{ $menu['color'] }} text-white">
                                <i class="fa-solid {{ $menu['icon'] }} text-sm"></i>
                            </span>
                            <span class="block text-[10px] font-semibold leading-tight text-slate-700">{{ $menu['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="mobile-dashboard-content space-y-3 px-3 pt-3">
                <div class="mobile-dashboard-card rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200">
                    <h2 class="mb-2 text-sm font-bold text-slate-800">Transaksi Terbaru</h2>
                    @forelse ($recentTransactions->take(4) as $t)
                        <div class="flex items-center justify-between border-b border-slate-100 py-2 last:border-0">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-700">{{ $t->invoice_number ?? 'SRV-'.$t->id }}</p>
                                <p class="text-[10px] text-slate-400">{{ optional($t->customer)->name ?? 'Pelanggan umum' }}</p>
                            </div>
                            <p class="ml-3 text-xs font-semibold text-slate-700">{{ $formatCurrency($t->total) }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada transaksi.</p>
                    @endforelse
                </div>

                <div class="mobile-dashboard-card mobile-landscape-only rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200">
                    <h2 class="mb-2 text-sm font-bold text-slate-800">Top 5 Produk Terlaris</h2>
                    @forelse ($topProducts->take(5) as $index => $item)
                        <div class="flex items-center justify-between border-b border-slate-100 py-2 last:border-0">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-700">{{ $index + 1 }}. {{ $item->productDisplayName('Produk tidak tersedia') }}</p>
                                <p class="text-[10px] text-slate-400">{{ (int) $item->total_quantity }} transaksi</p>
                            </div>
                            <p class="ml-3 text-xs font-semibold text-slate-700">{{ $formatCurrency($item->total_sales) }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada data penjualan produk.</p>
                    @endforelse
                </div>

                <div class="mobile-dashboard-card rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200">
                    <h2 class="mb-2 text-sm font-bold text-slate-800">Layanan Terbaru</h2>
                    @forelse ($recentServices->take(4) as $s)
                        <div class="flex items-center justify-between border-b border-slate-100 py-2 last:border-0">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-700">{{ $s->device }}</p>
                                <p class="text-[10px] uppercase text-slate-400">{{ optional($s->customer)->name ?? 'Pelanggan umum' }}</p>
                            </div>
                            <p class="ml-3 text-[10px] font-semibold text-amber-600">{{ ucfirst($s->status) }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada layanan.</p>
                    @endforelse
                </div>
            </div>

            <div class="fixed bottom-0 left-0 right-0 z-10 border-t border-slate-200 bg-white/95 px-5 py-2 backdrop-blur md:hidden">
                <div class="mx-auto flex max-w-sm items-center justify-between text-[11px] font-semibold text-slate-500">
                    <a href="{{ route('dashboard') }}" class="flex flex-col items-center text-indigo-600"><i class="fa-solid fa-house mb-1 text-base"></i>Dashboard</a>
                    <a href="{{ route('services.index') }}" class="flex flex-col items-center"><i class="fa-solid fa-comments mb-1 text-base"></i>Chats</a>
                    <a href="{{ route('dashboard') }}" class="flex flex-col items-center"><i class="fa-solid fa-moon mb-1 text-base"></i>Mode Gelap</a>
                    <a href="{{ route('profile.edit') }}" class="flex flex-col items-center"><i class="fa-solid fa-user mb-1 text-base"></i>Akun</a>
                </div>
            </div>
        </div>
    </div>

    <div class="hidden md:block space-y-8">
    {{-- ================= HEADER ================= --}}
    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-semibold text-gray-900">
            Dashboard
        </h1>
        <p class="text-sm text-gray-500">
            Ringkasan kinerja penjualan, layanan, dan inventaris hari ini.
        </p>
    </div>

    {{-- ================= KPI ================= --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        <div class="rounded-xl bg-white p-5 shadow border">
            <p class="text-xs uppercase text-gray-500">Penjualan Hari Ini</p>
            <p class="mt-2 text-2xl font-semibold text-gray-900">
                {{ $formatCurrency($todaySales) }}
            </p>
        </div>

        <div class="rounded-xl bg-white p-5 shadow border">
            <p class="text-xs uppercase text-gray-500">Transaksi Hari Ini</p>
            <p class="mt-2 text-2xl font-semibold text-gray-900">
                {{ $transactionsToday }}
            </p>
        </div>

        <div class="rounded-xl bg-white p-5 shadow border">
            <p class="text-xs uppercase text-gray-500">Pelanggan Aktif</p>
            <p class="mt-2 text-2xl font-semibold text-gray-900">
                {{ $customersCount }}
            </p>
        </div>

        <div class="rounded-xl bg-white p-5 shadow border">
            <p class="text-xs uppercase text-gray-500">Rata-rata Transaksi Hari Ini</p>
            <p class="mt-2 text-2xl font-semibold text-gray-900">
                {{ $formatCurrency($averageTransactionToday) }}
            </p>
        </div>

    </div>


    @php
        $operationalMetrics = [
            ['label' => 'Produk Aktif', 'value' => (int) $productsCount, 'color' => '#4f46e5'],
            ['label' => 'Layanan Berjalan', 'value' => (int) $activeServicesCount, 'color' => '#0ea5e9'],
            ['label' => 'Pelanggan Aktif', 'value' => (int) $customersCount, 'color' => '#f59e0b'],
        ];
        $operationalTotal = max(collect($operationalMetrics)->sum('value'), 1);
        $omzetToday = (float) $todaySales;
        $hppToday = (float) ($totalHppToday ?? 0);
        $omzetHppBase = max($omzetToday, $hppToday, 1);
        $omzetHppMetrics = [
            ['label' => 'Omzet Hari Ini', 'value' => $omzetToday, 'color' => '#16a34a'],
            ['label' => 'HPP Hari Ini', 'value' => $hppToday, 'color' => '#dc2626'],
        ];
    @endphp

    {{-- ================= CHART ================= --}}
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-xl bg-white p-6 shadow border">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">
                Tren Keuangan (7 Hari Terakhir)
            </h2>
            <canvas id="salesChart" height="120"></canvas>
        </div>

        <div class="rounded-xl bg-white p-6 shadow border space-y-4">
            <h2 class="text-lg font-semibold text-gray-900">
                Ringkasan Operasional
            </h2>

            <div class="grid gap-3 sm:grid-cols-3">
                @foreach($operationalMetrics as $metric)
                    @php
                        $percentage = (int) round(($metric['value'] / $operationalTotal) * 100);
                        $circumference = 2 * pi() * 36;
                        $offset = $circumference - (($percentage / 100) * $circumference);
                    @endphp
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-center">
                        <div class="mx-auto h-24 w-24">
                            <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                                <circle cx="50" cy="50" r="36" stroke="#e2e8f0" stroke-width="10" fill="none" />
                                <circle cx="50" cy="50" r="36" stroke="{{ $metric['color'] }}" stroke-width="10" fill="none" stroke-linecap="round" stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $offset }}" />
                            </svg>
                            <div class="-mt-16 text-center">
                                <p class="text-sm font-bold text-slate-800">{{ $percentage }}%</p>
                                <p class="text-[11px] text-slate-500">{{ number_format($metric['value']) }}</p>
                            </div>
                        </div>
                        <p class="mt-1 text-xs font-semibold text-slate-700">{{ $metric['label'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                @foreach($omzetHppMetrics as $metric)
                    @php
                        $percentage = (int) round(($metric['value'] / $omzetHppBase) * 100);
                        $circumference = 2 * pi() * 28;
                        $offset = $circumference - (($percentage / 100) * $circumference);
                    @endphp
                    <div class="rounded-xl border border-slate-200 bg-white p-3">
                        <div class="flex items-center gap-3">
                            <div class="h-16 w-16 shrink-0">
                                <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                                    <circle cx="50" cy="50" r="28" stroke="#e2e8f0" stroke-width="10" fill="none" />
                                    <circle cx="50" cy="50" r="28" stroke="{{ $metric['color'] }}" stroke-width="10" fill="none" stroke-linecap="round" stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $offset }}" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">{{ $metric['label'] }}</p>
                                <p class="text-sm font-bold text-slate-800">{{ $formatCurrency($metric['value']) }}</p>
                                <p class="text-[11px] font-semibold" style="color: {{ $metric['color'] }}">{{ $percentage }}% basis</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ================= ACTIVITY ================= --}}
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl bg-white p-6 shadow border">
            <h2 class="mb-4 text-lg font-semibold">Transaksi Terbaru</h2>

            @forelse ($recentTransactions as $t)
                <div class="flex justify-between border-b py-3 last:border-0">
                    <div>
                        <p class="font-medium">{{ $t->invoice_number ?? 'Invoice #'.$t->id }}</p>
                        <p class="text-xs text-gray-500">
                            {{ optional($t->customer)->name ?? 'Pelanggan umum' }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="font-medium">{{ $formatCurrency($t->total) }}</p>
                        <p class="text-xs text-gray-500">
                            {{ $t->created_at->format('d M Y') }}
                        </p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">Belum ada transaksi.</p>
            @endforelse
        </div>

        <div class="rounded-xl bg-white p-6 shadow border">
            <h2 class="mb-4 text-lg font-semibold">Layanan Terbaru</h2>

            @forelse ($recentServices as $s)
                <div class="flex justify-between border-b py-3 last:border-0">
                    <div>
                        <p class="font-medium">{{ $s->device }}</p>
                        <p class="text-xs text-gray-500">
                            {{ optional($s->customer)->name ?? 'Pelanggan umum' }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="font-medium">{{ ucfirst($s->status) }}</p>
                        <p class="text-xs text-gray-500">
                            {{ $s->created_at->format('d M Y') }}
                        </p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">Belum ada layanan.</p>
            @endforelse
        </div>
    </div>

    {{-- ================= TOP LIST ================= --}}
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl bg-white p-6 shadow border">
            <h2 class="mb-4 text-lg font-semibold">Top 5 Produk Terlaris</h2>

            @forelse ($topProducts as $index => $item)
                <div class="flex items-center justify-between border-b py-3 last:border-0">
                    <div>
                        <p class="font-medium">{{ $index + 1 }}. {{ $item->productDisplayName('Produk tidak tersedia') }}</p>
                        <p class="text-xs text-gray-500">{{ (int) $item->total_quantity }} item terjual</p>
                    </div>
                    <p class="font-medium text-right">{{ $formatCurrency($item->total_sales) }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-500">Belum ada data penjualan produk.</p>
            @endforelse
        </div>

        <div class="rounded-xl bg-white p-6 shadow border">
            <h2 class="mb-4 text-lg font-semibold">Top 5 Customer</h2>

            @forelse ($topCustomers as $index => $item)
                <div class="flex items-center justify-between border-b py-3 last:border-0">
                    <div>
                        <p class="font-medium">{{ $index + 1 }}. {{ $item->customer->name ?? 'Pelanggan tidak tersedia' }}</p>
                        <p class="text-xs text-gray-500">{{ (int) $item->total_transactions }} transaksi</p>
                    </div>
                    <p class="font-medium text-right">{{ $formatCurrency($item->total_spent) }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-500">Belum ada data customer.</p>
            @endforelse
        </div>
    </div>

</div>
</div>

{{-- ================= CHART.JS ================= --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('salesChart');

if (ctx) {
new Chart(ctx, {
    type: 'line',
    data: {
        labels: {!! json_encode($financeChartLabels) !!},
        datasets: [
            {
                label: 'Pemasukan',
                data: {!! json_encode($financeChartIncome) !!},
                borderColor: '#16a34a',
                backgroundColor: 'rgba(22,163,74,0.12)',
                tension: 0.4,
                fill: true,
            },
            {
                label: 'Pengeluaran',
                data: {!! json_encode($financeChartExpense) !!},
                borderColor: '#ef4444',
                backgroundColor: 'rgba(239,68,68,0.12)',
                tension: 0.4,
                fill: true,
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: true }
        },
        scales: {
            y: {
                ticks: {
                    callback: value =>
                        'Rp ' + value.toLocaleString('id-ID')
                }
            }
        }
    }
});
}
</script>
</x-app-layout>
