<x-app-layout title="Daftar Tenant">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 space-y-6">

        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Tenant</h1>
                <p class="mt-1 text-sm text-gray-500">Kelola tenant yang terhubung dengan sistem POS dengan tampilan lebih ringkas.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('tenants.shipping-report.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <span>📦</span>
                    <span>Laporan Pengiriman</span>
                </a>
                <form action="{{ route('tenants.sync-migrations') }}" method="POST" data-confirm="Jalankan sinkronisasi tabel untuk semua tenant?">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-white border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700 shadow-sm transition hover:bg-blue-50 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        <span>🔄</span>
                        <span>Sinkron Tabel</span>
                    </button>
                </form>
                <form action="{{ route('tenants.sync-roles') }}" method="POST" id="sync-role-form" class="flex flex-wrap items-center gap-2" data-confirm="Jalankan sinkronisasi role untuk tenant yang dipilih?">
                    @csrf
                    <div>
                        <label for="sync_role_tenant_search" class="sr-only">Cari tenant sinkron role</label>
                        <input
                            id="sync_role_tenant_search"
                            type="text"
                            list="sync_role_tenant_options"
                            autocomplete="off"
                            placeholder="Cari tenant"
                            class="rounded-lg border-emerald-200 py-2 text-sm text-emerald-700 shadow-sm placeholder:text-emerald-500 focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        <datalist id="sync_role_tenant_options">
                            @foreach ($tenantOptions as $tenantOption)
                                <option value="{{ $tenantOption->name }} ({{ $tenantOption->subdomain }})"></option>
                            @endforeach
                        </datalist>
                        <input id="sync_role_tenant_id" type="hidden" name="tenant_id" required>
                    </div>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-white border border-emerald-200 px-4 py-2 text-sm font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-50 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                        <span>🧩</span>
                        <span>Sinkron Role</span>
                    </button>
                </form>
                <form action="{{ route('tenants.sync-roles') }}" method="POST" data-confirm="Jalankan sinkronisasi role untuk semua tenant?">
                    @csrf
                    <input type="hidden" name="all_tenants" value="1">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                        <span>🧩</span>
                        <span>Sinkron Semua Role</span>
                    </button>
                </form>
                <a href="{{ route('tenants.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <span>➕</span>
                    <span>Tambah Tenant</span>
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700 shadow-sm">
                <span class="text-lg">✅</span>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
        @endif
        @if ($errors->has('general'))
            <div class="flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 shadow-sm">
                <span class="text-lg">⚠️</span>
                <p class="font-medium">{{ $errors->first('general') }}</p>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/50 px-6 py-4 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900">Tenant Aktif</h2>
                <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                    {{ $activeTenantsForUser->count() }} Tenant terhubung
                </span>
            </div>
            <div class="p-6">
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @forelse ($activeTenantsForUser as $activeTenant)
                        <div class="group flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition duration-200 hover:border-emerald-300 hover:shadow-md hover:ring-1 hover:ring-emerald-100" data-tenant-card-id="{{ $activeTenant->id }}">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 group-hover:text-emerald-700 transition">{{ $activeTenant->name }}</h3>
                                <p class="mt-1 text-sm text-gray-500 truncate">{{ $activeTenant->subdomain }}.{{ config('app.domain', 'contoh.com') }}</p>
                            </div>
                            <div class="mt-4 flex items-center">
                                @php
                                    $isTenantOnline = (bool) ($activeTenant->is_online ?? false);
                                @endphp
                                <span data-tenant-status-badge="{{ $activeTenant->id }}" class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $isTenantOnline ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/20' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $isTenantOnline ? 'bg-emerald-600' : 'bg-slate-400' }}"></span>
                                    {{ (bool) ($activeTenant->is_online ?? false) ? 'Online' : 'Offline / Logout' }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full rounded-xl border-2 border-dashed border-slate-200 p-8 text-center">
                            <p class="text-sm font-medium text-slate-500">Tidak ada tenant aktif yang terhubung dengan user ini.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="flex flex-col justify-center rounded-2xl border border-blue-100 bg-blue-50 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-blue-600">Total Tenant</p>
                <div class="mt-2 flex items-baseline gap-2">
                    <p class="text-3xl font-extrabold text-blue-900">{{ $tenants->total() }}</p>
                </div>
                <p class="mt-1 text-sm text-blue-600/80">Sesuai filter saat ini</p>
            </div>
            <div class="flex flex-col justify-center rounded-2xl border border-emerald-100 bg-emerald-50 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">Tenant Aktif (User)</p>
                <div class="mt-2 flex items-baseline gap-2">
                    <p class="text-3xl font-extrabold text-emerald-900">{{ $activeTenantsForUser->count() }}</p>
                </div>
                <p class="mt-1 text-sm text-emerald-600/80">Terhubung ke akun Anda</p>
            </div>
            <div class="flex flex-col justify-center rounded-2xl border border-indigo-100 bg-indigo-50 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-indigo-600">Update Aktivitas</p>
                <div class="mt-2 flex items-baseline gap-2">
                    <p class="text-3xl font-extrabold text-indigo-900">10<span class="text-lg font-semibold">dtk</span></p>
                </div>
                <p class="mt-1 text-sm text-indigo-600/80">Feed diperbarui otomatis</p>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Filter Pencarian</h2>
                    <p class="text-sm text-gray-500">Cari berdasarkan nama, status, atau jenis paket.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('tenants.index') }}" class="grid gap-5 md:grid-cols-4 items-end">
                <div>
                    <label for="search" class="block text-xs font-semibold uppercase text-gray-500 mb-2">Pencarian</label>
                    <input id="search" name="search" type="text" value="{{ $filters['search'] ?? '' }}" placeholder="Nama / subdomain..." class="w-full rounded-lg border-slate-300 py-2.5 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                </div>
                <div>
                    <label for="status" class="block text-xs font-semibold uppercase text-gray-500 mb-2">Status</label>
                    <select id="status" name="status" class="w-full rounded-lg border-slate-300 py-2.5 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Semua Status</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                        <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Ditangguhkan</option>
                    </select>
                </div>
                <div>
                    <label for="plan_id" class="block text-xs font-semibold uppercase text-gray-500 mb-2">Paket</label>
                    <select id="plan_id" name="plan_id" class="w-full rounded-lg border-slate-300 py-2.5 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Semua Paket</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected(($filters['plan_id'] ?? '') == $plan->id)>{{ $plan->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 inline-flex justify-center items-center rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-700 transition">
                        Terapkan
                    </button>
                    <a href="{{ route('tenants.index') }}" class="inline-flex justify-center items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        @php
            $tenantAuthFeedUrl = route('tenants.auth-logs.feed');
            $initialTenantAuthLogs = $tenantAuthLogs->map(function ($log) {
                return [
                    'id' => $log->id,
                    'tenant' => [
                        'id' => $log->tenant?->id,
                        'name' => $log->tenant?->name,
                        'subdomain' => $log->tenant?->subdomain,
                    ],
                    'user' => [
                        'id' => $log->tenant_user_id,
                        'name' => $log->user_name,
                        'email' => $log->user_email,
                    ],
                    'event' => $log->event,
                    'event_label' => $log->event === 'login' ? 'Login' : 'Logout',
                    'guard' => $log->guard,
                    'ip_address' => $log->ip_address,
                    'occurred_at' => optional($log->occurred_at)->toIso8601String(),
                    'occurred_at_human' => optional($log->occurred_at)->format('d M Y H:i:s'),
                ];
            })->values()->all();
            $initialTenantAuthLogsJson = json_encode(
                $initialTenantAuthLogs,
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
            );
            $syncRoleTenantMap = $tenantOptions
                ->mapWithKeys(fn ($tenant) => [strtolower($tenant->name.' ('.$tenant->subdomain.')') => $tenant->id])
                ->all();
            $syncRoleTenantMapJson = json_encode(
                $syncRoleTenantMap,
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
            );
        @endphp

        <div
    class="rounded-2xl border border-indigo-200 bg-indigo-50/50 p-6 shadow-sm"
    data-feed-url="{{ $tenantAuthFeedUrl }}"
    x-data="tenantAuthRealtime($el)"
    x-init="start()"
>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Aktivitas Sistem (Real-time)</h2>
            <p class="text-sm text-gray-500">Menampilkan history aktivitas login dan logout tenant.</p>
        </div>
        <span class="inline-flex animate-pulse items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
            Live Updates
        </span>
    </div>

    <div class="overflow-hidden rounded-xl border border-indigo-200 bg-white shadow-inner">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-indigo-100 text-sm">
                <thead class="bg-indigo-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-indigo-700">Waktu</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-indigo-700">Tenant</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-indigo-700">User</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-indigo-700">Event</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-indigo-700">Guard</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-indigo-700">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-indigo-50 bg-white" aria-live="polite">
                    <template x-if="!logs.length">
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-xs text-slate-500">Belum ada aktivitas login/logout tenant.</td>
                        </tr>
                    </template>

                    <template x-for="log in logs.slice(0, 25)" :key="log.id">
                        <tr class="hover:bg-indigo-50/60 transition">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600" x-text="log.occurred_at_human || '-' "></td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700" x-text="log.tenant?.name || 'Tenant'"></td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700" x-text="log.user?.name || 'User'"></td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                    :class="log.event === 'login' ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-rose-50 text-rose-700 ring-rose-600/20'"
                                    x-text="log.event_label || (log.event === 'login' ? 'Login' : 'Logout')"
                                ></span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600" x-text="log.guard || '-' "></td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600" x-text="log.ip_address || '-' "></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>


<div class="rounded-2xl border border-rose-200 bg-rose-50/60 p-6 shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-4">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">AI Deteksi Reverse Engineering Tenant</h2>
            <p class="text-sm text-gray-500">Menganalisa sinyal screenshot, halaman sensitif, burst aktivitas, jam tidak wajar, dan IP untuk menemukan tenant yang berisiko meniru atau mendokumentasikan aplikasi.</p>
            <p class="mt-1 text-xs text-rose-700">Hasil AI adalah indikasi awal dan wajib direview manual sebelum menyimpulkan pelanggaran.</p>
        </div>
        <form action="{{ route('tenants.analyze-reverse-engineering') }}" method="POST" class="flex items-center gap-2" data-confirm="Jalankan analisis AI reverse engineering untuk semua tenant?">
            @csrf
            <select name="days" class="rounded-lg border-rose-200 py-2 text-sm text-rose-700 shadow-sm focus:border-rose-500 focus:ring-rose-500">
                <option value="7">7 hari</option>
                <option value="30" selected>30 hari</option>
                <option value="90">90 hari</option>
            </select>
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 focus:ring-2 focus:ring-rose-500 focus:ring-offset-2">
                <span>🤖</span>
                <span>Analisa AI</span>
            </button>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-rose-200 bg-white shadow-inner">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-rose-100 text-sm">
                <thead class="bg-rose-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-rose-800">Tenant</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-rose-800">Skor</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-rose-800">Ringkasan AI</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-rose-800">Sinyal Utama</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-rose-800">Dianalisa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-rose-50 bg-white">
                    @forelse ($reverseEngineeringAnalyses as $analysis)
                        @php
                            $signals = $analysis->signals ?? [];
                        @endphp
                        <tr class="hover:bg-rose-50/60 transition">
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                <div class="font-semibold">{{ $analysis->tenant?->name ?? 'Tenant' }}</div>
                                <div class="text-xs text-slate-500">{{ $analysis->tenant?->subdomain ?? '-' }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @php
                                    $riskBadgeClasses = [
                                        'low' => 'bg-slate-50 text-slate-700 ring-slate-600/20',
                                        'medium' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                                        'high' => 'bg-orange-50 text-orange-700 ring-orange-600/20',
                                        'critical' => 'bg-red-50 text-red-700 ring-red-600/20',
                                    ][$analysis->risk_level] ?? 'bg-slate-50 text-slate-700 ring-slate-600/20';
                                @endphp
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $riskBadgeClasses }}">{{ $analysis->risk_score }}/100 · {{ str($analysis->risk_level)->title() }}</span>
                            </td>
                            <td class="max-w-md px-4 py-3 text-slate-600">{{ $analysis->ai_summary }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                <div>Screenshot: {{ $signals['screenshot_count'] ?? 0 }}</div>
                                <div>Halaman sensitif: {{ $signals['sensitive_page_screenshot_count'] ?? 0 }}</div>
                                <div>Burst/jam: {{ $signals['screenshot_burst_hours'] ?? 0 }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600">{{ $analysis->created_at?->format('d M Y H:i') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-xs text-slate-500">Belum ada hasil analisis. Klik Analisa AI untuk membuat baseline risiko tenant.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-6 shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-4">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Log Deteksi Screenshot Tenant/Outlet</h2>
            <p class="text-sm text-gray-500">Mencatat tenant/outlet dan user yang terdeteksi menekan tombol atau shortcut screenshot saat aplikasi digunakan.</p>
            <p class="mt-1 text-xs text-amber-700">Catatan: browser hanya dapat mendeteksi sinyal keyboard tertentu seperti Print Screen atau shortcut sistem, bukan file screenshot yang dibuat di luar browser.</p>
        </div>
        <a href="{{ route('tenants.screenshot-logs.feed') }}" class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/20">
            Feed JSON
        </a>
    </div>

    <div class="overflow-hidden rounded-xl border border-amber-200 bg-white shadow-inner">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-amber-100 text-sm">
                <thead class="bg-amber-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-amber-800">Waktu</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-amber-800">Tenant/Outlet</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-amber-800">User</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-amber-800">Deteksi</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-amber-800">Halaman</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-amber-800">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-amber-50 bg-white">
                    @forelse ($tenantScreenshotLogs as $log)
                        <tr class="hover:bg-amber-50/60 transition">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600">{{ $log->occurred_at?->format('d M Y H:i:s') ?? '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                <div class="font-semibold">{{ $log->outlet_name ?: ($log->tenant?->name ?? 'Tenant') }}</div>
                                <div class="text-xs text-slate-500">{{ $log->tenant?->subdomain ?? '-' }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                <div>{{ $log->user_name ?? 'User' }}</div>
                                <div class="text-xs text-slate-500">{{ $log->user_email ?? '-' }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">{{ str($log->detection_type)->replace('_', ' ')->title() }}</span>
                            </td>
                            <td class="max-w-xs truncate px-4 py-3 text-slate-600" title="{{ $log->page_url }}">{{ $log->route_name ?: $log->page_url ?: '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-xs text-slate-500">Belum ada log deteksi screenshot.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="flex flex-col rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto rounded-2xl">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Tenant Info</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Status & Paket</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Masa Aktif</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Database</th>
                            <th scope="col" class="px-6 py-4 text-right text-xs font-bold uppercase tracking-wider text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($tenants as $tenant)
                            <tr class="hover:bg-slate-50 transition-colors duration-200">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="flex flex-col">
                                        <span class="text-sm font-bold text-slate-900">{{ $tenant->name }}</span>
                                        <span class="mt-1 inline-flex w-fit items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                                            {{ $tenant->subdomain }}
                                        </span>
                                    </div>
                                </td>
                                
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="flex flex-col items-start gap-1.5">
                                        @if ($tenant->status === 'active')
                                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Aktif</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-yellow-50 px-2.5 py-0.5 text-xs font-semibold text-yellow-800 ring-1 ring-inset ring-yellow-600/20">Ditangguhkan</span>
                                        @endif
                                        <span class="text-xs text-slate-500 font-medium">{{ $tenant->plan->name ?? 'Tidak ada paket' }}</span>
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-6 py-4">
                                    @php
                                        $subscription = $tenant->latestSubscription;
                                    @endphp
                                    <div class="flex flex-col gap-1 text-sm">
                                        @if ($subscription?->end_date)
                                            <span class="text-slate-700 font-medium">{{ $subscription->end_date->format('d M Y') }}</span>
                                            @if ($subscription->end_date->isPast())
                                                <span class="text-xs text-red-600 font-bold">Kadaluarsa</span>
                                            @else
                                                <span class="text-xs text-slate-500">{{ $subscription->auto_renew ? 'Perpanjang Otomatis' : 'Manual' }}</span>
                                            @endif
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="font-mono text-xs text-slate-500 rounded bg-slate-100 px-2 py-1">{{ $tenant->database_name }}</span>
                                    <div class="mt-1 text-xs text-slate-400">Dibuat: {{ $tenant->created_at?->format('d M y') }}</div>
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-3">
                                        <a href="{{ route('tenants.edit', $tenant) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-900 transition">Kelola</a>
                                        <form action="{{ route('tenants.reset-admin-credentials', $tenant) }}" method="POST" data-confirm="Reset username & password tenant ini? Username akan menjadi {{ $tenant->subdomain }}@{{ config('app.domain', 'contoh.com') }} dan password menjadi admin123.">
                                            @csrf
                                            <button type="submit" class="text-sm font-semibold text-amber-600 hover:text-amber-900 transition">Reset User</button>
                                        </form>
                                        <form action="{{ route('tenants.reset-database', $tenant) }}" method="POST" data-confirm="Reset database tenant ini? Data yang tersisa hanya user, role, dan pengaturan toko.">
                                            @csrf
                                            <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-900 transition">Reset DB</button>
                                        </form>
                                        <form action="{{ route('tenants.destroy', $tenant) }}" method="POST" data-confirm="Hapus tenant ini secara permanen? Database tenant akan dihapus dan tidak dapat dikembalikan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm font-semibold text-red-700 hover:text-red-900 transition">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <span class="text-4xl mb-3">📭</span>
                                        <p class="text-sm font-medium text-slate-500">Belum ada tenant yang terdaftar atau sesuai dengan filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if ($tenants->hasPages())
                <div class="border-t border-slate-200 bg-white px-6 py-4 rounded-b-2xl">
                    {{ $tenants->links() }}
                </div>
            @endif
        </div>

    </div>

    <script>
        window.initialTenantAuthLogs = {!! $initialTenantAuthLogsJson ?: '[]' !!};

        function tenantAuthRealtime(element) {
            const initialLogs = Array.isArray(window.initialTenantAuthLogs) ? window.initialTenantAuthLogs : [];

            return {
                feedUrl: element.dataset.feedUrl,
                logs: initialLogs.filter((log) => ['login', 'logout'].includes(log.event)),
                seenIds: new Set(initialLogs.map((log) => log.id)),
                pollHandle: null,
                onRealtimeUpdate: null,
                start() {
                    this.pollHandle = setInterval(() => this.fetchUpdates(), 10000);

                    this.onRealtimeUpdate = (event) => {
                        const payload = event?.detail || {};
                        const log = payload.log;

                        if (!log || !['login', 'logout'].includes(log.event) || this.seenIds.has(log.id)) {
                            return;
                        }

                        this.seenIds.add(log.id);
                        this.logs = [log, ...this.logs].slice(0, 120);
                        this.updateTenantStatusBadge(payload.tenant?.id, Boolean(payload.tenant_online));
                    };

                    window.addEventListener('tenant-auth-status-updated', this.onRealtimeUpdate);
                },
                updateTenantStatusBadge(tenantId, isOnline) {
                    if (!tenantId) {
                        return;
                    }

                    const badge = document.querySelector(`[data-tenant-status-badge="${tenantId}"]`);
                    if (!badge) {
                        return;
                    }

                    badge.className = isOnline
                        ? 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                        : 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/20';

                    badge.innerHTML = `<span class="h-1.5 w-1.5 rounded-full ${isOnline ? 'bg-emerald-600' : 'bg-slate-400'}"></span>${isOnline ? 'Online' : 'Offline / Logout'}`;
                },
                async fetchUpdates() {
                    try {
                        const latest = this.logs[0]?.occurred_at;
                        const url = latest ? `${this.feedUrl}?since=${encodeURIComponent(latest)}` : this.feedUrl;
                        const response = await fetch(url, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                Accept: 'application/json',
                            },
                        });

                        if (!response.ok) return;

                        const payload = await response.json();
                        const incoming = (Array.isArray(payload.logs) ? payload.logs : [])
                            .filter((log) => ['login', 'logout'].includes(log.event));
                        const fresh = incoming.filter((log) => !this.seenIds.has(log.id));

                        if (!fresh.length) return;

                        fresh.forEach((log) => this.seenIds.add(log.id));
                        this.logs = [...fresh, ...this.logs].slice(0, 120);
                    } catch (error) {
                        console.error(error);
                    }
                },
                destroy() {
                    if (this.pollHandle) {
                        clearInterval(this.pollHandle);
                    }

                    if (this.onRealtimeUpdate) {
                        window.removeEventListener('tenant-auth-status-updated', this.onRealtimeUpdate);
                    }
                },
            };
        }

        function initSyncRoleTenantSearch() {
            const form = document.getElementById('sync-role-form');
            const searchInput = document.getElementById('sync_role_tenant_search');
            const tenantIdInput = document.getElementById('sync_role_tenant_id');

            if (!form || !searchInput || !tenantIdInput) {
                return;
            }

            const tenantMap = JSON.parse('{!! $syncRoleTenantMapJson !!}');

            const updateSelectedTenant = () => {
                const selectedTenantId = tenantMap[searchInput.value.trim().toLowerCase()] || '';

                tenantIdInput.value = selectedTenantId;
                tenantIdInput.setCustomValidity(selectedTenantId ? '' : 'Pilih tenant dari daftar yang tersedia.');
            };

            searchInput.addEventListener('input', updateSelectedTenant);
            form.addEventListener('submit', (event) => {
                updateSelectedTenant();

                if (!tenantIdInput.value) {
                    event.preventDefault();
                    searchInput.focus();
                    form.reportValidity();
                }
            });
        }

        initSyncRoleTenantSearch();
    </script>
</x-app-layout>
