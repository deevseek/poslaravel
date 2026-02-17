<x-app-layout title="Daftar Tenant">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Tenant</h1>
            <p class="text-gray-600">Kelola tenant yang terhubung dengan sistem POS.</p>
        </div>
        <div class="flex items-center gap-3">
            <form action="{{ route('tenants.sync-migrations') }}" method="POST" onsubmit="return confirm('Jalankan sinkronisasi tabel untuk semua tenant?')">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                    🔄
                    <span>Sinkronkan Tabel Tenant</span>
                </button>
            </form>
            <form action="{{ route('tenants.sync-roles') }}" method="POST" onsubmit="return confirm('Jalankan sinkronisasi role untuk semua tenant?')">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-emerald-200 px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">
                    🧩
                    <span>Sinkronkan Role Tenant</span>
                </button>
            </form>
            <a href="{{ route('tenants.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
                ➕
                <span>Tambah Tenant</span>
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->has('general'))
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first('general') }}
        </div>
    @endif

    <div class="mb-6 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Tenant Aktif untuk User Saat Ini</h2>
                <p class="text-sm text-gray-600">Daftar tenant aktif yang memiliki user ID {{ auth()->id() }}.</p>
            </div>
            <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                {{ $activeTenantsForUser->count() }} tenant
            </span>
        </div>

        <div class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($activeTenantsForUser as $activeTenant)
                <div class="rounded-lg border border-emerald-100 bg-emerald-50/30 p-4">
                    <h3 class="text-sm font-semibold text-gray-900">{{ $activeTenant->name }}</h3>
                    <p class="text-xs text-gray-600">{{ $activeTenant->subdomain }}.{{ config('app.domain', 'contoh.com') }}</p>
                    <div class="mt-2 inline-flex items-center rounded-full px-2 py-1 text-[11px] font-semibold"
                         @class([
                             'bg-green-50 text-green-700' => (bool) ($activeTenant->is_online ?? false),
                             'bg-gray-100 text-gray-600' => ! (bool) ($activeTenant->is_online ?? false),
                         ])>
                        {{ (bool) ($activeTenant->is_online ?? false) ? 'Aktif' : 'Logout / Tidak Aktif' }}
                    </div>
                </div>
            @empty
                <div class="rounded-lg border border-dashed border-gray-200 p-4 text-sm text-gray-500">
                    Tidak ada tenant aktif yang terhubung dengan user ini.
                </div>
            @endforelse
        </div>
    </div>

    <div class="mb-6 rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Filter Tenant</h2>
                <p class="text-sm text-gray-600">Cari tenant berdasarkan nama, subdomain, status, atau paket.</p>
            </div>
            <span class="text-sm text-gray-500">
                Menampilkan {{ $tenants->total() }} tenant
            </span>
        </div>

        <form method="GET" action="{{ route('tenants.index') }}" class="mt-4 grid gap-4 md:grid-cols-4">
            <div>
                <label for="search" class="text-xs font-semibold uppercase text-gray-500">Pencarian</label>
                <input
                    id="search"
                    name="search"
                    type="text"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Nama atau subdomain"
                    class="mt-2 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                />
            </div>
            <div>
                <label for="status" class="text-xs font-semibold uppercase text-gray-500">Status</label>
                <select
                    id="status"
                    name="status"
                    class="mt-2 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                >
                    <option value="">Semua Status</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                    <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Ditangguhkan</option>
                </select>
            </div>
            <div>
                <label for="plan_id" class="text-xs font-semibold uppercase text-gray-500">Paket</label>
                <select
                    id="plan_id"
                    name="plan_id"
                    class="mt-2 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                >
                    <option value="">Semua Paket</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}" @selected(($filters['plan_id'] ?? '') == $plan->id)>{{ $plan->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Terapkan Filter
                </button>
                <a href="{{ route('tenants.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Reset
                </a>
            </div>
        </form>
    </div>


    <div
        class="mb-6 rounded-lg border border-indigo-200 bg-indigo-50/30 p-5 shadow-sm"
        x-data="tenantAuthRealtime({
            feedUrl: '{{ route('tenants.auth-logs.feed') }}',
            initialLogs: @js($tenantAuthLogs->map(function ($log) {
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
            })->values()->all())
        })"
        x-init="start()"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Log Login/Logout Tenant (Real-time)</h2>
                <p class="text-sm text-gray-600">Pantau aktivitas login dan logout user dari seluruh tenant aktif.</p>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="toggleNotifications()"
                    class="inline-flex items-center rounded-lg border px-3 py-1.5 text-xs font-semibold"
                    :class="notificationsEnabled ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-gray-200 bg-white text-gray-700'"
                >
                    <span x-text="notificationsEnabled ? 'Notifikasi ON' : 'Notifikasi OFF'"></span>
                </button>
                <span class="inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                    Update tiap 10 detik
                </span>
            </div>
        </div>

        <template x-if="toasts.length">
            <div class="mt-4 space-y-2">
                <template x-for="toast in toasts" :key="toast.id">
                    <div class="rounded-lg border px-3 py-2 text-sm" :class="toast.event === 'login' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-700'">
                        <span class="font-semibold" x-text="toast.message"></span>
                    </div>
                </template>
            </div>
        </template>

        <div class="mt-4 overflow-hidden rounded-lg border border-indigo-100 bg-white">
            <div class="max-h-80 overflow-auto">
                <table class="min-w-full divide-y divide-indigo-100 text-sm">
                    <thead class="bg-indigo-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-indigo-700">Waktu</th>
                            <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-indigo-700">Tenant</th>
                            <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-indigo-700">User</th>
                            <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-indigo-700">Event</th>
                            <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-indigo-700">Guard/IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-indigo-50">
                        <template x-for="log in logs" :key="log.id">
                            <tr>
                                <td class="px-4 py-2 text-gray-600" x-text="log.occurred_at_human || '-' "></td>
                                <td class="px-4 py-2 text-gray-700">
                                    <div class="font-semibold" x-text="log.tenant?.name || '-' "></div>
                                    <div class="text-xs text-gray-500" x-text="log.tenant?.subdomain || '-' "></div>
                                </td>
                                <td class="px-4 py-2 text-gray-700">
                                    <div class="font-semibold" x-text="log.user?.name || 'User tidak diketahui'"></div>
                                    <div class="text-xs text-gray-500" x-text="log.user?.email || '-' "></div>
                                </td>
                                <td class="px-4 py-2">
                                    <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-semibold"
                                          :class="log.event === 'login' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                          x-text="log.event_label || log.event"></span>
                                </td>
                                <td class="px-4 py-2 text-xs text-gray-500">
                                    <div x-text="(log.guard || '-') + ' / ' + (log.ip_address || '-')"></div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="!logs.length">
                            <td colspan="5" class="px-4 py-4 text-center text-sm text-gray-500">Belum ada log login/logout tenant.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Subdomain</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Paket</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Berakhir</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Perpanjang</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Pembayaran</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Database</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Dibuat</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($tenants as $tenant)
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $tenant->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $tenant->subdomain }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $tenant->plan->name ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if ($tenant->status === 'active')
                                <span class="inline-flex items-center rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">Aktif</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700">Ditangguhkan</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @php
                                $subscription = $tenant->latestSubscription;
                            @endphp
                            @if ($subscription?->end_date)
                                <div class="text-sm text-gray-700">
                                    {{ $subscription->end_date->format('d M Y') }}
                                </div>
                                @if ($subscription->end_date->isPast())
                                    <span class="inline-flex items-center rounded-full bg-red-50 px-2 py-1 text-[11px] font-semibold text-red-700">Kadaluarsa</span>
                                @endif
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if ($subscription)
                                @if ($subscription->auto_renew)
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">Otomatis</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">Manual</span>
                                @endif
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if ($tenant->registration?->midtrans_order_id)
                                <div class="text-xs text-gray-500">{{ $tenant->registration->midtrans_order_id }}</div>
                                <span class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-1 text-[11px] font-semibold text-indigo-700">
                                    {{ strtoupper($tenant->registration->midtrans_transaction_status ?? 'PAID') }}
                                </span>
                            @else
                                <span class="text-gray-400">Manual</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $tenant->database_name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $tenant->created_at?->format('d M Y') }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('tenants.edit', $tenant) }}" class="rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50">Kelola</a>
                                <form action="{{ route('tenants.reset-database', $tenant) }}" method="POST" onsubmit="return confirm('Reset database tenant ini? Data yang tersisa hanya user, role, dan pengaturan toko.')">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">Reset DB</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada tenant terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $tenants->links() }}
    </div>

    <script>
        function tenantAuthRealtime({ feedUrl, initialLogs = [] }) {
            return {
                feedUrl,
                logs: initialLogs,
                seenIds: new Set(initialLogs.map((log) => log.id)),
                pollHandle: null,
                notificationsEnabled: false,
                toasts: [],
                start() {
                    if ('Notification' in window && Notification.permission === 'granted') {
                        this.notificationsEnabled = true;
                    }

                    this.pollHandle = setInterval(() => this.fetchUpdates(), 10000);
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

                        if (!response.ok) {
                            return;
                        }

                        const payload = await response.json();
                        const incoming = Array.isArray(payload.logs) ? payload.logs : [];
                        const fresh = incoming.filter((log) => !this.seenIds.has(log.id));

                        if (!fresh.length) {
                            return;
                        }

                        fresh.forEach((log) => {
                            this.seenIds.add(log.id);
                            const message = `[${log.tenant?.name || '-'}] ${log.user?.name || 'User'} ${log.event === 'login' ? 'login' : 'logout'}`;
                            this.toasts.unshift({ id: `${log.id}-${Date.now()}`, event: log.event, message });
                            this.toasts = this.toasts.slice(0, 5);

                            if (this.notificationsEnabled && 'Notification' in window) {
                                new Notification('Aktivitas Tenant', {
                                    body: message,
                                    tag: `tenant-auth-${log.id}`,
                                });
                            }
                        });

                        this.logs = [...fresh, ...this.logs].slice(0, 120);
                    } catch (error) {
                        console.error(error);
                    }
                },
                async toggleNotifications() {
                    if (!('Notification' in window)) {
                        return;
                    }

                    if (Notification.permission === 'default') {
                        const permission = await Notification.requestPermission();
                        this.notificationsEnabled = permission === 'granted';
                        return;
                    }

                    this.notificationsEnabled = Notification.permission === 'granted'
                        ? !this.notificationsEnabled
                        : false;
                },
            };
        }
    </script>

</x-app-layout>
