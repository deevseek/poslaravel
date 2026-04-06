<nav class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-6 lg:px-10">
    <div class="flex items-center gap-3">
        <button type="button" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-2 text-slate-600 shadow-sm transition hover:bg-slate-50 lg:hidden" @click="sidebarOpen = !sidebarOpen">
            <span class="sr-only">Toggle sidebar</span>
            <i class="fas fa-bars"></i>
        </button>
        <div class="hidden items-center gap-2 text-sm font-semibold text-slate-700 lg:flex">
            <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-700">POS</span>
            <span>{{ config('app.name') }}</span>
        </div>
        <div class="hidden items-center gap-4 text-sm font-medium text-slate-600 md:flex">
            @if(! auth()->user()?->hasRole(['karyawan', 'teknisi']))
                <a href="{{ route('dashboard') }}" class="rounded-full px-3 py-2 transition {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'hover:bg-slate-100 hover:text-slate-900' }}">Dashboard</a>
            @endif
            <a href="{{ route('customers.index') }}" class="rounded-full px-3 py-2 transition {{ request()->routeIs('customers.*') ? 'bg-blue-50 text-blue-700' : 'hover:bg-slate-100 hover:text-slate-900' }}">Customers</a>
            <a href="{{ route('suppliers.index') }}" class="rounded-full px-3 py-2 transition {{ request()->routeIs('suppliers.*') ? 'bg-blue-50 text-blue-700' : 'hover:bg-slate-100 hover:text-slate-900' }}">Suppliers</a>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <button id="theme-toggle" type="button" class="inline-flex items-center justify-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50" aria-label="Aktifkan mode gelap" aria-pressed="false">
            <i class="fas fa-moon text-slate-500" data-theme-icon-dark></i>
            <i class="fas fa-sun hidden text-amber-500" data-theme-icon-light></i>
            <span class="hidden sm:inline" data-theme-toggle-label>Mode Gelap</span>
        </button>

        <div class="relative" x-data="{ open: false }">
            <button type="button" class="flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50" @click="open = !open">
                <i class="far fa-user text-slate-500"></i>
                <span class="hidden text-sm font-semibold sm:inline">{{ auth()->user()->name }}</span>
                <i class="fas fa-chevron-down text-xs text-slate-400"></i>
            </button>
            <div x-cloak x-show="open" x-transition.origin.top.right @click.outside="open = false" class="absolute right-0 mt-3 w-64 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lg">
            <div class="border-b border-slate-100 px-4 py-3">
                <p class="text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                <p class="text-xs text-slate-500">{{ auth()->user()->email }}</p>
            </div>
            <div class="p-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-red-200 bg-red-50 px-4 py-2 text-sm font-semibold text-red-600 transition hover:border-red-300 hover:bg-red-100">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </button>
                </form>
            </div>
        </div>
        </div>
    </div>
</nav>
