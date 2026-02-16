<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <div x-data="{ sidebarOpen: false }" class="flex min-h-screen">
        @include('layouts.sidebar')

        <div class="flex min-h-screen flex-1 flex-col lg:ml-64">
            @include('layouts.navigation')

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-10">
                @isset($header)
                    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="text-lg font-semibold text-slate-900">
                            {{ $header }}
                        </div>
                    </div>
                @elseif(View::hasSection('header'))
                    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="text-lg font-semibold text-slate-900">
                            @yield('header')
                        </div>
                    </div>
                @endif

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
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
            <div class="absolute inset-0 bg-slate-950/70 backdrop-blur-sm"></div>
            <div x-transition.scale class="relative w-full max-w-lg overflow-hidden rounded-3xl border border-violet-200 bg-white shadow-2xl">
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
                        <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
                            Saya Mengerti
                        </button>
                        <a href="{{ route('settings.index') }}" class="rounded-xl bg-gradient-to-r from-fuchsia-600 to-violet-600 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-violet-300/40 transition hover:opacity-95">
                            Buka Pengaturan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

</body>
</html>
