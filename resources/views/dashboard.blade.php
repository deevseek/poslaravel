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

    <div class="hidden md:block">
        <div class="mx-auto max-w-[1600px] space-y-8 rounded-[2rem] bg-slate-50/80 p-1 dark:bg-slate-950">
            {{-- ================= HEADER ================= --}}
            <div class="flex flex-col gap-4 rounded-3xl border border-slate-200 bg-white px-6 py-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="mb-2 inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
                        <i class="fa-solid fa-calendar-day"></i>
                        {{ now()->translatedFormat('l, d M Y') }}
                    </div>
                    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                        Dashboard
                    </h1>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Ringkasan kinerja penjualan, layanan, dan inventaris hari ini.
                    </p>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/60">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-sm shadow-blue-600/20">
                        <i class="fa-solid fa-store"></i>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Store</p>
                        <p class="text-sm font-bold text-slate-900 dark:text-white">{{ $storeName }}</p>
                    </div>
                </div>
            </div>

            {{-- ================= KPI ================= --}}
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-4">
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300">
                            <i class="fa-solid fa-chart-column text-xl"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Penjualan Hari Ini</p>
                            <p class="mt-1 truncate text-2xl font-extrabold text-slate-900 dark:text-white">{{ $formatCurrency($todaySales) }}</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">vs kemarin <span class="font-semibold text-blue-600 dark:text-blue-300">0%</span></p>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-4">
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <i class="fa-solid fa-receipt text-xl"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Transaksi Hari Ini</p>
                            <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ $transactionsToday }}</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Jumlah transaksi tercatat</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-4">
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300">
                            <i class="fa-solid fa-users text-xl"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Pelanggan Aktif</p>
                            <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ $customersCount }}</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Total pelanggan aktif</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-4">
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                            <i class="fa-solid fa-coins text-xl"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Rata-Rata Transaksi</p>
                            <p class="mt-1 truncate text-2xl font-extrabold text-slate-900 dark:text-white">{{ $formatCurrency($averageTransactionToday) }}</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Rata-rata hari ini</p>
                        </div>
                    </div>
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

            {{-- ================= CHART & OPERATIONAL ================= --}}
            <div class="grid gap-5 xl:grid-cols-3">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_12px_35px_rgba(15,23,42,0.06)] dark:border-slate-800 dark:bg-slate-900 xl:col-span-2">
                    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900 dark:text-white">Tren Keuangan (7 Hari Terakhir)</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Perbandingan pemasukan dan pengeluaran</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>Pemasukan</span>
                            <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300"><span class="h-2.5 w-2.5 rounded-full bg-red-500"></span>Pengeluaran</span>
                            <button type="button" class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 dark:border-slate-800 dark:text-slate-300">7 Hari Terakhir</button>
                        </div>
                    </div>
                    <div class="h-[360px]">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-5">
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Ringkasan Operasional</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Komposisi aktivitas utama toko</p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-3 xl:grid-cols-1 2xl:grid-cols-3">
                        @foreach($operationalMetrics as $metric)
                            @php
                                $percentage = (int) round(($metric['value'] / $operationalTotal) * 100);
                                $circumference = 2 * pi() * 36;
                                $offset = $circumference - (($percentage / 100) * $circumference);
                            @endphp
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-center dark:border-slate-800 dark:bg-slate-950/50">
                                <div class="relative mx-auto h-24 w-24">
                                    <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                                        <circle cx="50" cy="50" r="36" stroke="#e2e8f0" stroke-width="10" fill="none" />
                                        <circle cx="50" cy="50" r="36" stroke="{{ $metric['color'] }}" stroke-width="10" fill="none" stroke-linecap="round" stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $offset }}" />
                                    </svg>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                                        <p class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $percentage }}%</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ number_format($metric['value']) }}</p>
                                    </div>
                                </div>
                                <p class="mt-2 text-xs font-bold text-slate-700 dark:text-slate-200">{{ $metric['label'] }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                        @foreach($omzetHppMetrics as $metric)
                            @php
                                $percentage = (int) round(($metric['value'] / $omzetHppBase) * 100);
                                $circumference = 2 * pi() * 28;
                                $offset = $circumference - (($percentage / 100) * $circumference);
                            @endphp
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                                <div class="flex items-center gap-3">
                                    <div class="h-16 w-16 shrink-0">
                                        <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                                            <circle cx="50" cy="50" r="28" stroke="#e2e8f0" stroke-width="10" fill="none" />
                                            <circle cx="50" cy="50" r="28" stroke="{{ $metric['color'] }}" stroke-width="10" fill="none" stroke-linecap="round" stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $offset }}" />
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $metric['label'] }}</p>
                                        <p class="truncate text-sm font-extrabold text-slate-900 dark:text-white">{{ $formatCurrency($metric['value']) }}</p>
                                        <p class="text-[11px] font-bold" style="color: {{ $metric['color'] }}">{{ $percentage }}% basis</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- ================= ACTIVITY ================= --}}
            <div class="grid gap-5 xl:grid-cols-2">
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5 dark:border-slate-800">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900 dark:text-white">Transaksi Terbaru</h2>
                            <p class="text-sm text-slate-500 dark:text-slate-400">Aktivitas penjualan paling baru</p>
                        </div>
                        @if(Route::has('transactions.index'))
                            <a href="{{ route('transactions.index') }}" class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-700 hover:bg-blue-100 dark:bg-blue-500/10 dark:text-blue-300">Lihat Semua</a>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-950/50 dark:text-slate-400">
                                <tr><th class="px-6 py-3 text-left font-bold">No. Invoice</th><th class="px-4 py-3 text-left font-bold">Tanggal</th><th class="px-4 py-3 text-left font-bold">Pelanggan</th><th class="px-4 py-3 text-right font-bold">Total</th><th class="px-6 py-3 text-right font-bold">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($recentTransactions as $t)
                                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                        <td class="px-6 py-4 font-bold text-slate-900 dark:text-white">{{ $t->invoice_number ?? 'Invoice #'.$t->id }}</td>
                                        <td class="px-4 py-4 text-slate-500 dark:text-slate-400">{{ $t->created_at->format('d M Y') }}</td>
                                        <td class="px-4 py-4 text-slate-600 dark:text-slate-300">{{ optional($t->customer)->name ?? 'Pelanggan umum' }}</td>
                                        <td class="px-4 py-4 text-right font-bold text-slate-900 dark:text-white">{{ $formatCurrency($t->total) }}</td>
                                        <td class="px-6 py-4 text-right"><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">Selesai</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada transaksi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-6 py-5 dark:border-slate-800">
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Layanan Terbaru</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Progress service terbaru dari pelanggan</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-950/50 dark:text-slate-400">
                                <tr><th class="px-6 py-3 text-left font-bold">Device</th><th class="px-4 py-3 text-left font-bold">Pelanggan</th><th class="px-4 py-3 text-left font-bold">Status</th><th class="px-6 py-3 text-right font-bold">Tanggal</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($recentServices as $s)
                                    @php
                                        $statusKey = strtolower($s->status ?? 'menunggu');
                                        $statusClass = match($statusKey) {
                                            'menunggu' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
                                            'dikerjakan', 'proses' => 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300',
                                            'selesai' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
                                            'diambil' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                            'batal' => 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300',
                                            default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                        <td class="px-6 py-4 font-bold text-slate-900 dark:text-white">{{ $s->device }}</td>
                                        <td class="px-4 py-4 text-slate-600 dark:text-slate-300">{{ optional($s->customer)->name ?? 'Pelanggan umum' }}</td>
                                        <td class="px-4 py-4"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusClass }}">{{ ucfirst($s->status) }}</span></td>
                                        <td class="px-6 py-4 text-right text-slate-500 dark:text-slate-400">{{ $s->created_at->format('d M Y') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada layanan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ================= TOP LIST ================= --}}
            <div class="grid gap-5 xl:grid-cols-2">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">Top 5 Produk Terlaris</h2>
                    <p class="mb-5 text-sm text-slate-500 dark:text-slate-400">Produk dengan performa penjualan terbaik</p>
                    <div class="space-y-3">
                        @forelse ($topProducts as $index => $item)
                            <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-extrabold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">{{ $index + 1 }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-bold text-slate-900 dark:text-white">{{ $item->productDisplayName('Produk tidak tersedia') }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ (int) $item->total_quantity }} item terjual</p>
                                    </div>
                                </div>
                                <p class="ml-4 shrink-0 text-right font-extrabold text-slate-900 dark:text-white">{{ $formatCurrency($item->total_sales) }}</p>
                            </div>
                        @empty
                            <div class="rounded-2xl border border-dashed border-slate-200 p-8 text-center text-sm text-slate-500 dark:border-slate-800 dark:text-slate-400">Belum ada data penjualan produk.</div>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">Top 5 Customer</h2>
                    <p class="mb-5 text-sm text-slate-500 dark:text-slate-400">Customer dengan kontribusi transaksi tertinggi</p>
                    <div class="space-y-3">
                        @forelse ($topCustomers as $index => $item)
                            <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-violet-100 text-xs font-extrabold text-violet-700 dark:bg-violet-500/10 dark:text-violet-300">{{ $index + 1 }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-bold text-slate-900 dark:text-white">{{ $item->customer->name ?? 'Pelanggan tidak tersedia' }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ (int) $item->total_transactions }} transaksi</p>
                                    </div>
                                </div>
                                <p class="ml-4 shrink-0 text-right font-extrabold text-slate-900 dark:text-white">{{ $formatCurrency($item->total_spent) }}</p>
                            </div>
                        @empty
                            <div class="rounded-2xl border border-dashed border-slate-200 p-8 text-center text-sm text-slate-500 dark:border-slate-800 dark:text-slate-400">Belum ada data customer.</div>
                        @endforelse
                    </div>
                </div>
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
                pointRadius: 3,
                pointHoverRadius: 5,
                borderWidth: 3,
            },
            {
                label: 'Pengeluaran',
                data: {!! json_encode($financeChartExpense) !!},
                borderColor: '#ef4444',
                backgroundColor: 'rgba(239,68,68,0.12)',
                tension: 0.4,
                fill: true,
                pointRadius: 3,
                pointHoverRadius: 5,
                borderWidth: 3,
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { display: false },
            tooltip: { mode: 'index', intersect: false }
        },
        scales: {
            x: {
                grid: { color: 'rgba(148, 163, 184, 0.14)', borderDash: [6, 6] },
                ticks: { color: '#64748b', font: { family: 'Inter, ui-sans-serif, system-ui', size: 12 } }
            },
            y: {
                grid: { color: 'rgba(148, 163, 184, 0.18)', borderDash: [6, 6] },
                ticks: {
                    color: '#64748b',
                    font: { family: 'Inter, ui-sans-serif, system-ui', size: 12 },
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
