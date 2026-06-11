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

        <button type="button" class="app-nav-btn relative inline-flex h-10 w-10 items-center justify-center rounded-full shadow-sm" aria-label="Notifikasi">
            <i class="far fa-bell text-slate-500"></i>
            <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-blue-600 ring-2 ring-white dark:ring-slate-900"></span>
        </button>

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
