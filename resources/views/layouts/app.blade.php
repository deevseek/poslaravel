<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script>
        (() => {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @if (session()->has('tenant_login_realtime_event'))
        <script>
            window.__pendingTenantAuthStatusEvent = @json(session('tenant_login_realtime_event'));
        </script>
    @endif
</head>
@php
        $tenantManager = app(\App\Tenancy\Support\TenantManager::class);
        $currentTenant = $tenantManager->current() ?? $tenantManager->resolve(request());
        $routeName = request()->route()?->getName() ?? '';
        $legacyMobileExcludedPrefixes = [
            'pos.',
            'services.',
            'customers.',
            'suppliers.',
            'categories.',
            'products.',
            'purchases.',
            'stock-movements.',
            'finances.',
        ];

        $enableModernMobileUi = ! collect($legacyMobileExcludedPrefixes)
            ->contains(fn (string $prefix) => str_starts_with($routeName, $prefix));
    @endphp

<body class="app-shell min-h-screen antialiased transition-colors duration-200 {{ $enableModernMobileUi ? 'mobile-modern-ui' : '' }}" data-tenant-id="{{ $currentTenant?->id }}" data-auth-user-id="{{ auth()->id() }}" data-route-name="{{ $routeName }}">
    <div x-data="{ sidebarOpen: false }" class="flex min-h-screen">
        @include('layouts.sidebar')

        <div class="app-main-content flex min-h-screen flex-1 flex-col lg:ml-72">
            @include('layouts.navigation')

            <main class="mobile-readable flex-1 px-4 py-5 sm:px-6 sm:py-7 lg:px-8 xl:px-10 {{ $enableModernMobileUi ? 'mobile-modern-main' : '' }}">
                @isset($header)
                    <div class="app-page-header mb-5">
                        <div class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                            {{ $header }}
                        </div>
                    </div>
                @elseif(View::hasSection('header'))
                    <div class="app-page-header mb-5">
                        <div class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                            @yield('header')
                        </div>
                    </div>
                @endif

                <div class="app-content mx-auto w-full {{ request()->routeIs('pos.*') ? 'max-w-none' : 'max-w-[1600px]' }}">
                    @isset($slot)
                        {{ $slot }}
                    @else
                        @yield('content')
                    @endisset
                </div>
            </main>
        </div>
    </div>




    @php
        $subscriptionExpiredDialog = session('subscription_expired_dialog');
    @endphp

    @if ($subscriptionExpiredDialog)
        <div
            x-data="{ open: true }"
            x-show="open"
            x-transition.opacity
            class="fixed inset-0 z-[70] flex items-center justify-center px-4"
            aria-live="assertive"
            role="dialog"
            aria-modal="true"
        >
            <div class="app-overlay absolute inset-0 backdrop-blur-sm"></div>
            <div x-transition.scale class="app-card relative w-full max-w-lg overflow-hidden rounded-3xl">
                <div class="absolute -top-20 right-0 h-48 w-48 rounded-full bg-violet-500/20 blur-3xl"></div>
                <div class="absolute -bottom-24 -left-10 h-56 w-56 rounded-full bg-fuchsia-500/20 blur-3xl"></div>

                <div class="relative p-8">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-fuchsia-500 to-violet-600 text-white shadow-lg shadow-violet-200">
                        <i class="fas fa-crown text-2xl"></i>
                    </div>

                    <h2 class="text-center text-2xl font-bold tracking-tight text-slate-900">
                        {{ $subscriptionExpiredDialog['title'] ?? 'Langganan Kadaluarsa' }}
                    </h2>
                    <p class="mt-3 text-center text-sm leading-relaxed text-slate-600">
                        {{ $subscriptionExpiredDialog['message'] ?? 'Silakan lakukan perpanjangan langganan untuk melanjutkan akses fitur aplikasi.' }}
                    </p>

                    <div class="mt-6 rounded-2xl border border-violet-100 bg-violet-50/80 p-4 text-sm text-violet-900">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-shield-alt mt-0.5"></i>
                            <p>Untuk sementara hanya menu <span class="font-semibold">Pengaturan</span> yang dapat diakses hingga perpanjangan selesai.</p>
                        </div>
                    </div>

                    <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                        <button type="button" @click="open = false" class="app-btn-ghost rounded-xl px-4 py-2 text-sm font-semibold">
                            Saya Mengerti
                        </button>
                        <a href="{{ route('settings.index') }}" class="app-btn-primary rounded-xl px-4 py-2 text-sm font-semibold shadow-lg shadow-blue-500/20 hover:opacity-95">
                            Buka Pengaturan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif


    <div id="app-modern-dialog" class="pointer-events-none fixed inset-0 z-[90] hidden items-center justify-center px-4" aria-live="assertive">
        <div data-overlay class="app-overlay absolute inset-0 backdrop-blur-sm"></div>
        <div data-dialog-card class="app-card relative w-full max-w-xl overflow-hidden rounded-[28px] p-8 sm:p-10 transition-all duration-200">
            <div class="absolute -top-16 right-0 h-40 w-40 rounded-full bg-indigo-500/15 blur-3xl"></div>
            <div class="absolute -bottom-20 -left-10 h-44 w-44 rounded-full bg-fuchsia-500/15 blur-3xl"></div>

            <div class="relative">
                <div id="app-modern-dialog-icon" class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-200">
                    <i class="fas fa-circle-info text-xl"></i>
                </div>
                <h3 id="app-modern-dialog-title" class="text-center text-3xl font-extrabold tracking-tight text-slate-900">Konfirmasi Aksi</h3>
                <p id="app-modern-dialog-message" class="mt-4 text-center text-xl leading-relaxed text-slate-700"></p>

                <div class="mt-8 flex items-center justify-center gap-3">
                    <button type="button" id="app-modern-dialog-cancel" class="app-btn-ghost rounded-xl px-4 py-2 text-sm font-semibold">Batal</button>
                    <button type="button" id="app-modern-dialog-confirm" class="app-btn-primary rounded-xl px-4 py-2 text-sm font-semibold shadow-lg shadow-blue-500/20 hover:opacity-95">Lanjutkan</button>
                </div>
            </div>
        </div>
    </div>

    <div id="app-global-loading" class="pointer-events-none fixed inset-0 z-[95] hidden items-center justify-center px-4">
        <div class="app-overlay absolute inset-0 backdrop-blur-[2px]"></div>
        <div class="app-card relative flex w-full max-w-sm items-center gap-3 rounded-2xl px-5 py-4">
            <svg class="h-6 w-6 animate-spin text-blue-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-90" fill="currentColor" d="M12 2a10 10 0 0 1 10 10h-4a6 6 0 0 0-6-6V2z"></path>
            </svg>
            <div>
                <p class="text-sm font-semibold text-slate-900">Sedang memproses data...</p>
                <p class="text-xs text-slate-500">Mohon tunggu sebentar, jangan tutup halaman ini.</p>
            </div>
        </div>
    </div>


    @auth
        @if ($currentTenant)
            <script>
                (() => {
                    const endpoint = @json(route('tenants.screenshot-logs.store'));
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                    const routeName = document.body?.dataset?.routeName || null;
                    let lastSentAt = 0;

                    const sendScreenshotLog = (detectionType, metadata = {}) => {
                        const now = Date.now();
                        if (now - lastSentAt < 3000) {
                            return;
                        }
                        lastSentAt = now;

                        fetch(endpoint, {
                            method: 'POST',
                            keepalive: true,
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest',
                                Accept: 'application/json',
                            },
                            body: JSON.stringify({
                                detection_type: detectionType,
                                page_url: window.location.href,
                                route_name: routeName,
                                metadata: {
                                    ...metadata,
                                    detected_at_client: new Date().toISOString(),
                                    viewport: `${window.innerWidth}x${window.innerHeight}`,
                                },
                            }),
                        }).catch(() => {});
                    };

                    document.addEventListener('keyup', (event) => {
                        if (event.key === 'PrintScreen') {
                            sendScreenshotLog('print_screen_key', { key: event.key });
                        }
                    });

                    document.addEventListener('keydown', (event) => {
                        const key = String(event.key || '').toLowerCase();
                        if (event.metaKey && event.shiftKey && ['3', '4', '5', 's'].includes(key)) {
                            sendScreenshotLog('os_screenshot_shortcut', { key: event.key, metaKey: true, shiftKey: true });
                        }
                    });
                })();
            </script>
        @endif
    @endauth

    
<script>
        (() => {
            const modal = document.getElementById('app-modern-dialog');
            if (!modal) return;

            const titleEl = document.getElementById('app-modern-dialog-title');
            const messageEl = document.getElementById('app-modern-dialog-message');
            const confirmBtn = document.getElementById('app-modern-dialog-confirm');
            const cancelBtn = document.getElementById('app-modern-dialog-cancel');
            const iconEl = document.getElementById('app-modern-dialog-icon');
            const dialogCardEl = modal.querySelector('[data-dialog-card]');
            const overlayEl = modal.querySelector('[data-overlay]');
            const globalLoading = document.getElementById('app-global-loading');

            let resolver = null;
            let submitLock = false;

            const setLoadingState = (isLoading) => {
                if (!globalLoading) return;

                globalLoading.classList.toggle('hidden', !isLoading);
                globalLoading.classList.toggle('flex', isLoading);
                globalLoading.classList.toggle('pointer-events-none', !isLoading);

                document.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
                    button.disabled = isLoading;
                });
            };

            const closeDialog = (result = false) => {
                modal.classList.add('hidden', 'pointer-events-none');
                modal.classList.remove('flex');
                if (resolver) resolver(result);
                resolver = null;
            };

            const openDialog = ({ type = 'confirm', title, message, confirmText = 'Lanjutkan', cancelText = 'Batal' }) => {
                titleEl.textContent = title || (type === 'alert' ? 'Informasi' : 'Konfirmasi Aksi');
                messageEl.textContent = message || 'Apakah Anda yakin ingin melanjutkan?';
                confirmBtn.textContent = confirmText;
                cancelBtn.textContent = cancelText;

                confirmBtn.classList.remove('bg-emerald-500', 'border-emerald-500', 'shadow-emerald-500/20', 'hover:bg-emerald-600', 'px-9', 'py-3', 'text-lg');
                confirmBtn.classList.add('app-btn-primary', 'shadow-lg', 'shadow-blue-500/20', 'hover:opacity-95');
                dialogCardEl?.classList.remove('ring-2', 'ring-emerald-200/80', 'bg-gradient-to-br', 'from-white', 'to-slate-50');

                if (type === 'alert') {
                    cancelBtn.classList.add('hidden');
                    iconEl.className = 'mx-auto mb-8 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-500 text-white shadow-xl shadow-emerald-300/60';
                    iconEl.innerHTML = '<i class="fas fa-circle-check text-2xl"></i>';
                    confirmBtn.classList.remove('app-btn-primary', 'shadow-blue-500/20', 'hover:opacity-95');
                    confirmBtn.classList.add('bg-emerald-500', 'border-emerald-500', 'shadow-emerald-500/20', 'hover:bg-emerald-600', 'px-9', 'py-3', 'text-lg');
                    dialogCardEl?.classList.add('ring-2', 'ring-emerald-200/80', 'bg-gradient-to-br', 'from-white', 'to-slate-50');
                } else {
                    cancelBtn.classList.remove('hidden');
                    iconEl.className = 'mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-200';
                    iconEl.innerHTML = '<i class="fas fa-triangle-exclamation text-xl"></i>';
                }

                modal.classList.remove('hidden', 'pointer-events-none');
                modal.classList.add('flex');

                return new Promise((resolve) => {
                    resolver = resolve;
                });
            };

            window.appDialogs = {
                confirm: (message, options = {}) => openDialog({ type: 'confirm', message, ...options }),
                alert: (message, options = {}) => openDialog({ type: 'alert', message, confirmText: options.confirmText || 'Mengerti', ...options }),
            };

            confirmBtn.addEventListener('click', () => closeDialog(true));
            cancelBtn.addEventListener('click', () => closeDialog(false));
            overlayEl.addEventListener('click', () => closeDialog(false));
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeDialog(false);
                }
            });

            document.addEventListener('submit', async (event) => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement)) return;

                if (form.dataset.confirmBypass === '1') {
                    delete form.dataset.confirmBypass;
                    return;
                }

                const message = event.submitter?.dataset.confirm || form.dataset.confirm;
                if (!message) return;

                event.preventDefault();
                const isConfirmed = await window.appDialogs.confirm(message, {
                    title: 'Mohon Konfirmasi',
                    confirmText: 'Ya, Lanjutkan',
                    cancelText: 'Batalkan',
                });

                if (isConfirmed) {
                    form.dataset.confirmBypass = '1';
                    if (!submitLock) {
                        submitLock = true;
                        setLoadingState(true);
                    }
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit(event.submitter || undefined);
                    } else {
                        form.submit();
                    }
                    return;
                }

                const shouldAlertOk = (event.submitter?.dataset.confirmOk === '1') || (form.dataset.confirmOk === '1');
                if (shouldAlertOk) {
                    await window.appDialogs.alert('OK', {
                        title: 'Informasi',
                    });
                }
            }, true);

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || event.defaultPrevented || submitLock) return;

                const formMethod = (form.getAttribute('method') || 'get').toLowerCase();
                if (formMethod === 'get') return;

                submitLock = true;
                setLoadingState(true);
            }, false);

            document.addEventListener('click', async (event) => {
                const trigger = event.target.closest('a[data-confirm]');
                if (!trigger) return;

                event.preventDefault();
                const message = trigger.dataset.confirm;
                const ok = await window.appDialogs.confirm(message, {
                    title: 'Mohon Konfirmasi',
                    confirmText: 'Ya, Lanjutkan',
                    cancelText: 'Batalkan',
                });

                if (ok && trigger.href) {
                    window.location.href = trigger.href;
                }
            });

            window.dispatchEvent(new Event('codex:dialogs-ready'));
        })();
    </script>

</body>
</html>
