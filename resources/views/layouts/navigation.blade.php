@php
    $homeRoute = request()->routeIs('contributor.*') ? route('contributor.dashboard') : route('dashboard');
    $routeName = request()->route()?->getName() ?? 'dashboard';
    $segments = collect(explode('.', $routeName))->filter()->values();
    $moduleLabel = request()->routeIs('pos.*') ? 'Point of Sales' : ($segments->first() ? str($segments->first())->replace('-', ' ')->headline() : 'Dashboard');
    $actionSegment = $segments->last();

    if ($actionSegment === 'index') {
        $actionSegment = $segments->count() > 1 ? $segments->get($segments->count() - 2) : $segments->first();
    }

    $actionLabel = request()->routeIs('pos.*')
        ? 'POS'
        : ($actionSegment ? str($actionSegment)->replace('-', ' ')->headline() : 'Overview');
@endphp

<nav class="app-navbar sticky top-0 z-30 flex min-h-16 items-center justify-between gap-3 px-4 py-3 backdrop-blur sm:px-6 lg:px-8 xl:px-10">
    <div class="flex min-w-0 items-center gap-3">
        <button type="button" class="app-nav-btn inline-flex items-center justify-center rounded-xl p-2 shadow-sm lg:hidden" @click="sidebarOpen = !sidebarOpen">
            <span class="sr-only">Toggle sidebar</span>
            <i class="fas fa-bars"></i>
        </button>

        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                <a href="{{ $homeRoute }}" class="hover:text-blue-600">Home</a>
                <i class="fas fa-chevron-right text-[10px]"></i>
                <span class="truncate text-slate-700 dark:text-slate-200">{{ $moduleLabel }}</span>
            </div>
            <p class="mt-0.5 truncate text-sm font-bold text-slate-900 dark:text-slate-100 sm:text-base">{{ $actionLabel }}</p>
        </div>
    </div>

    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
        <button id="theme-toggle" type="button" class="app-nav-btn inline-flex items-center justify-center gap-2 rounded-full px-3 py-2 text-sm font-semibold shadow-sm" aria-label="Aktifkan mode gelap" aria-pressed="false">
            <i class="fas fa-moon text-slate-500" data-theme-icon-dark></i>
            <i class="fas fa-sun hidden text-amber-400" data-theme-icon-light></i>
            <span class="hidden sm:inline" data-theme-toggle-label>Mode Gelap</span>
        </button>

        <div
            class="relative"
            x-data="notificationCenter(@js(route('notifications.summary')), @js(route('dashboard')))"
            @keydown.escape.window="open = false"
        >
            <button
                type="button"
                class="app-nav-btn relative inline-flex h-10 w-10 items-center justify-center rounded-full shadow-sm"
                :aria-expanded="open.toString()"
                aria-haspopup="true"
                aria-label="Buka pusat notifikasi"
                @click="open = !open; if (open) load()"
            >
                <i class="far fa-bell text-slate-500 dark:text-slate-300" :class="total > 0 ? 'text-red-500 dark:text-red-400' : ''"></i>
                <span
                    x-show="total > 0"
                    x-cloak
                    class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white"
                    x-text="badgeLabel()"
                ></span>
            </button>

            <div
                x-cloak
                x-show="open"
                x-transition.origin.top.right
                @click.outside="open = false"
                class="absolute right-0 top-full z-50 mt-3 w-96 overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-900 shadow-xl dark:border-slate-700 dark:bg-slate-900 dark:text-white"
            >
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-700">
                    <div>
                        <p class="text-sm font-bold text-slate-900 dark:text-white">Notifikasi</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            <span x-text="total"></span> perlu diperhatikan
                        </p>
                    </div>
                    <button type="button" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200" @click="load()" aria-label="Muat ulang notifikasi">
                        <i class="fas fa-rotate-right text-xs" :class="loading ? 'animate-spin' : ''"></i>
                    </button>
                </div>

                <div class="max-h-[420px] overflow-y-auto p-2">
                    <template x-if="error">
                        <div class="px-4 py-6 text-center">
                            <p class="text-sm font-semibold text-red-600" x-text="error"></p>
                            <button
                                type="button"
                                @click="load()"
                                class="mt-3 rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white"
                            >
                                Muat ulang
                            </button>
                        </div>
                    </template>

                    <template x-if="!error && items.length === 0">
                        <div class="px-4 py-6 text-center">
                            <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800">
                                <i class="far fa-bell-slash"></i>
                            </div>
                            <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                Tidak ada notifikasi penting
                            </p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Operasional aman saat ini.
                            </p>
                        </div>
                    </template>

                    <template x-if="!error && items.length > 0">
                        <div class="space-y-1">
                            <template x-for="item in items" :key="item.type + '-' + item.title">
                                <a
                                    :href="item.url"
                                    @click="open = false"
                                    class="flex gap-3 rounded-xl px-3 py-3 hover:bg-slate-50 dark:hover:bg-slate-800"
                                >
                                    <div
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full"
                                        :class="{
                                            'bg-red-100 text-red-600 dark:bg-red-500/15 dark:text-red-300': item.tone === 'danger',
                                            'bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300': item.tone === 'warning',
                                            'bg-blue-100 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300': item.tone === 'info',
                                            'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300': item.tone === 'success',
                                        }"
                                    >
                                        <i class="fas" :class="item.icon"></i>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white" x-text="item.title"></p>
                                            <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="item.status"></span>
                                        </div>
                                        <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300" x-text="item.message"></p>
                                    </div>
                                </a>
                            </template>
                        </div>
                    </template>
                </div>

                <template x-if="items.length > 0">
                    <div class="border-t border-slate-200 p-3 dark:border-slate-700">
                        <a
                            :href="dashboardUrl"
                            class="flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-100"
                        >
                            Lihat semua
                            <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                </template>
            </div>
        </div>

        <div class="relative" x-data="{ open: false }">
            <button type="button" class="app-nav-btn flex items-center gap-2 rounded-full py-1.5 pl-1.5 pr-3 text-sm font-semibold shadow-sm" @click="open = !open">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="hidden max-w-32 truncate text-sm font-semibold text-slate-700 dark:text-slate-100 sm:inline">{{ auth()->user()->name }}</span>
                <i class="fas fa-chevron-down text-xs text-slate-500 dark:text-slate-400"></i>
            </button>
            <div x-cloak x-show="open" x-transition.origin.top.right @click.outside="open = false" class="app-card absolute right-0 mt-3 w-64 overflow-hidden rounded-2xl">
                <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-700">
                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->email }}</p>
                </div>
                <div class="p-4">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="app-btn-danger w-full rounded-xl">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</nav>
