<nav class="app-navbar sticky top-0 z-30 flex h-16 items-center justify-between px-4 backdrop-blur sm:px-6 lg:px-10">
    <div class="flex items-center gap-3">
        <button type="button" class="app-nav-btn inline-flex items-center justify-center rounded-lg p-2 shadow-sm lg:hidden" @click="sidebarOpen = !sidebarOpen">
            <span class="sr-only">Toggle sidebar</span>
            <i class="fas fa-bars"></i>
        </button>
        @if(! auth()->user()?->hasRole('contributor'))
            <div class="hidden items-center gap-2 text-sm font-semibold app-nav-text lg:flex">
                <span class="app-nav-chip rounded-full px-2.5 py-1 text-xs font-semibold">POS</span>
                <span>{{ config('app.name') }}</span>
            </div>
            <div class="hidden items-center gap-4 text-sm font-medium app-nav-text md:flex">
                @if(! auth()->user()?->hasRole(['karyawan', 'teknisi']))
                    <a href="{{ route('dashboard') }}" class="rounded-full px-3 py-2 transition {{ request()->routeIs('dashboard') ? 'app-nav-chip' : 'app-nav-item' }}">Dashboard</a>
                @endif
                <a href="{{ route('customers.index') }}" class="rounded-full px-3 py-2 transition {{ request()->routeIs('customers.*') ? 'app-nav-chip' : 'app-nav-item' }}">Customers</a>
                <a href="{{ route('suppliers.index') }}" class="rounded-full px-3 py-2 transition {{ request()->routeIs('suppliers.*') ? 'app-nav-chip' : 'app-nav-item' }}">Suppliers</a>
            </div>
        @endif
    </div>

    <div class="flex items-center gap-3">
        <button id="theme-toggle" type="button" class="app-nav-btn inline-flex items-center justify-center gap-2 rounded-full px-3 py-2 text-sm font-semibold shadow-sm" aria-label="Aktifkan mode gelap" aria-pressed="false">
            <i class="fas fa-moon app-nav-muted" data-theme-icon-dark></i>
            <i class="fas fa-sun hidden text-amber-300" data-theme-icon-light></i>
            <span class="hidden sm:inline" data-theme-toggle-label>Mode Gelap</span>
        </button>

        <div class="relative" x-data="{ open: false }">
            <button type="button" class="app-nav-btn flex items-center gap-2 rounded-full px-3 py-2 text-sm font-semibold shadow-sm" @click="open = !open">
                <i class="far fa-user app-nav-muted"></i>
                <span class="hidden text-sm font-semibold app-nav-text sm:inline">{{ auth()->user()->name }}</span>
                <i class="fas fa-chevron-down text-xs app-nav-muted"></i>
            </button>
            <div x-cloak x-show="open" x-transition.origin.top.right @click.outside="open = false" class="app-card absolute right-0 mt-3 w-64 overflow-hidden rounded-2xl">
            <div class="border-b px-4 py-3">
                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ auth()->user()->name }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->email }}</p>
            </div>
            <div class="p-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-red-300/50 bg-red-50/80 px-4 py-2 text-sm font-semibold text-red-500 transition hover:border-red-300 hover:bg-red-100/90 dark:border-red-400/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:border-red-300/40 dark:hover:bg-red-500/20">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </button>
                </form>
            </div>
        </div>
        </div>
    </div>
</nav>
