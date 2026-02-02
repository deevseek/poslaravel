<div x-cloak x-show="sidebarOpen" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden" @click="sidebarOpen = false"></div>

<aside class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full transform bg-slate-900 text-slate-100 transition duration-200 ease-in-out lg:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
    <div class="flex items-center justify-between border-b border-slate-800 px-6 py-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <x-application-logo class="h-10 w-10 rounded-full bg-white p-1" />
            <div>
                <p class="text-sm font-semibold uppercase text-slate-100">POS Dealer</p>
                <p class="text-xs text-slate-400">Komputer & Service</p>
            </div>
        </a>
        <button type="button" class="rounded-lg border border-slate-700 p-2 text-slate-300 transition hover:bg-slate-800 lg:hidden" @click="sidebarOpen = false">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="h-full overflow-y-auto px-4 py-6">
        <nav class="space-y-6">
            <div class="space-y-1">
                @feature('dashboard')
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-chart-line text-base"></i>
                        <span>Dashboard</span>
                    </a>
                @endfeature

                @feature('pos')
                    <a href="{{ route('pos.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('pos.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-receipt text-base"></i>
                        <span>Point of Sales</span>
                    </a>
                @endfeature

                @feature('service')
                    <a href="{{ route('services.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('services.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-tools text-base"></i>
                        <span>Servis</span>
                    </a>
                @endfeature

                @feature('customers')
                    <a href="{{ route('customers.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('customers.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-user text-base"></i>
                        <span>Customers</span>
                    </a>
                @endfeature

                @feature('suppliers')
                    <a href="{{ route('suppliers.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('suppliers.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-truck text-base"></i>
                        <span>Suppliers</span>
                    </a>
                @endfeature

                @feature('product')
                    <a href="{{ route('categories.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('categories.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-tags text-base"></i>
                        <span>Kategori</span>
                    </a>
                    <a href="{{ route('products.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('products.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-boxes text-base"></i>
                        <span>Produk</span>
                    </a>
                @endfeature

                @feature('purchase')
                    <a href="{{ route('purchases.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('purchases.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-shopping-cart text-base"></i>
                        <span>Pembelian</span>
                    </a>
                @endfeature

                @feature('stock')
                    <a href="{{ route('stock-movements.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('stock-movements.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-dolly text-base"></i>
                        <span>Pergerakan Stok</span>
                    </a>
                @endfeature

                @feature('finance')
                    <a href="{{ route('finances.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('finances.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-coins text-base"></i>
                        <span>Keuangan</span>
                    </a>
                @endfeature
            </div>

            @if(app(\App\Support\SubscriptionFeatureService::class)->hasFeature('hrd')
                || app(\App\Support\SubscriptionFeatureService::class)->hasFeature('payroll'))
                <div class="space-y-2">
                    <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">HRD</p>
                    <div class="space-y-1">
                        @feature('hrd')
                            @permission('hrd.manage')
                                <a href="{{ route('hrd.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('hrd.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-chart-line text-base"></i>
                                    <span>Ringkasan HRD</span>
                                </a>
                                <a href="{{ route('employees.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('employees.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-id-badge text-base"></i>
                                    <span>Karyawan</span>
                                </a>
                            @endpermission
                            @permission('attendance.manage|hrd.manage')
                                <a href="{{ route('attendances.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('attendances.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-eye text-base"></i>
                                    <span>Absensi</span>
                                </a>
                            @endpermission
                            @permission('hrd.manage')
                                <a href="{{ route('hrd-settings.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('hrd-settings.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-user-clock text-base"></i>
                                    <span>Pengaturan HRD</span>
                                </a>
                            @endpermission
                        @endfeature
                        @feature('payroll')
                            <a href="{{ route('payrolls.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('payrolls.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fas fa-file-invoice-dollar text-base"></i>
                                <span>Payroll</span>
                            </a>
                        @endfeature
                    </div>
                </div>
            @endif

            @if(app(\App\Support\SubscriptionFeatureService::class)->hasFeature('users')
                || app(\App\Support\SubscriptionFeatureService::class)->hasFeature('roles'))
                <div class="space-y-2">
                    <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Pengguna</p>
                    <div class="space-y-1">
                        @feature('users')
                            <a href="{{ route('users.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('users.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fas fa-users text-base"></i>
                                <span>Users</span>
                            </a>
                        @endfeature
                        @feature('roles')
                            <a href="{{ route('roles.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('roles.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fas fa-user-shield text-base"></i>
                                <span>Roles & Permissions</span>
                            </a>
                        @endfeature
                    </div>
                </div>
            @endif

            <div class="space-y-1">
                @feature('settings')
                    <a href="{{ route('settings.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('settings.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-cog text-base"></i>
                        <span>Pengaturan</span>
                    </a>
                @endfeature
            </div>

            @if($isCentralDomain)
                @feature('tenants')
                    <div class="space-y-2">
                        <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Tenant</p>
                        <div class="space-y-1">
                            <a href="{{ route('tenants.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('tenants.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fas fa-building text-base"></i>
                                <span>Daftar Tenant</span>
                            </a>
                            <a href="{{ route('tenant-registrations.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('tenant-registrations.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fas fa-file-signature text-base"></i>
                                <span>Pendaftaran Tenant</span>
                            </a>
                            <a href="{{ route('subscription-plans.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('subscription-plans.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fas fa-box text-base"></i>
                                <span>Manajemen Paket</span>
                            </a>
                        </div>
                    </div>
                @endfeature
            @endif

            @feature('warranty')
                <div class="space-y-2">
                    <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Garansi</p>
                    <div class="space-y-1">
                        <a href="{{ route('warranties.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('warranties.index') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-shield-alt text-base"></i>
                            <span>Daftar Garansi</span>
                        </a>
                        <a href="{{ route('warranties.reminder') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('warranties.reminder') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-bell text-base"></i>
                            <span>Reminder Garansi</span>
                        </a>
                        <a href="{{ route('warranties.create') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('warranties.create') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-clipboard-check text-base"></i>
                            <span>Klaim Garansi</span>
                        </a>
                    </div>
                </div>
            @endfeature
        </nav>
    </div>
</aside>
