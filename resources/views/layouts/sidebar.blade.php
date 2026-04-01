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

    <div class="h-full overflow-y-auto px-4 py-6 pb-20">
        <nav class="space-y-6">
            {{-- MENU UTAMA --}}
            <div class="space-y-1">
                @php
                    $canViewDashboardMenu = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('dashboard')
                        && auth()->user()?->can('dashboard.view');
                @endphp

                @if($canViewDashboardMenu)
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fas fa-chart-line text-base"></i>
                        <span>Dashboard</span>
                    </a>
                @endif

                @feature('pos')
                    @permission('pos.access')
                        <a href="{{ route('pos.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('pos.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-receipt text-base"></i>
                            <span>Point of Sales</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('service')
                    @permission('service.access')
                        <a href="{{ route('services.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('services.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-tools text-base"></i>
                            <span>Servis</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('customers')
                    @permission('customer.manage')
                        <a href="{{ route('customers.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('customers.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-user text-base"></i>
                            <span>Customers</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('suppliers')
                    @permission('supplier.manage')
                        <a href="{{ route('suppliers.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('suppliers.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-truck text-base"></i>
                            <span>Suppliers</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('product')
                    @permission('inventory.view')
                        <a href="{{ route('categories.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('categories.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-tags text-base"></i>
                            <span>Kategori</span>
                        </a>
                        <a href="{{ route('products.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('products.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-boxes text-base"></i>
                            <span>Produk</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('purchase')
                    @permission('purchase.view')
                        <a href="{{ route('purchases.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('purchases.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-shopping-cart text-base"></i>
                            <span>Pembelian</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('stock')
                    @permission('inventory.view')
                        <a href="{{ route('stock-movements.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('stock-movements.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-dolly text-base"></i>
                            <span>Pergerakan Stok</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('finance')
                    @permission('finance.view')
                        <a href="{{ route('finances.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('finances.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-coins text-base"></i>
                            <span>Keuangan</span>
                        </a>
                    @endpermission
                @endfeature
            {{-- MODUL PERCETAKAN --}}
            @php
                $hasPrintFeature = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('print');
                $canManagePrint = auth()->user()->can('print.manage');
            @endphp

            @if($hasPrintFeature && $canManagePrint)
                <div class="space-y-2">
                    <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Percetakan</p>
                    <div class="space-y-1">
                        <a href="{{ route('print.dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('print.dashboard') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-print text-base"></i>
                            <span>Dashboard Percetakan</span>
                        </a>
                        <a href="{{ route('print.products.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('print.products.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-box text-base"></i>
                            <span>Produk Percetakan</span>
                        </a>
                        <a href="{{ route('print.products.composition') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('print.products.composition') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-sitemap text-base"></i>
                            <span>Product Composition</span>
                        </a>
                        <a href="{{ route('print.materials.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('print.materials.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-layer-group text-base"></i>
                            <span>Bahan & Material</span>
                        </a>
                        <a href="{{ route('print.orders.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('print.orders.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-clipboard-list text-base"></i>
                            <span>Pesanan Percetakan</span>
                        </a>
                        <a href="{{ route('print.reports.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('print.reports.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-chart-bar text-base"></i>
                            <span>Laporan Percetakan</span>
                        </a>
                        <a href="{{ route('print.settings.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('print.settings.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-sliders-h text-base"></i>
                            <span>Pengaturan Harga</span>
                        </a>
                    </div>
                </div>
            @endif

            {{-- MODUL HRD --}}
            @php
                $hasHrdFeature = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('hrd');
                $hasPayrollFeature = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('payroll');
                $canManageHrd = auth()->user()->can('hrd.manage');
                $canViewAttendance = auth()->user()->can('attendance.manage') || auth()->user()->can('hrd.manage');
                $canRequestLeave = auth()->user()->can('leave.request');
                $canApproveLeave = auth()->user()->can('leave.approve');
                $canManagePayroll = auth()->user()->can('payroll.manage');
            @endphp

            @if(($hasHrdFeature && ($canManageHrd || $canViewAttendance || $canRequestLeave || $canApproveLeave)) || ($hasPayrollFeature && $canManagePayroll))
                <div class="space-y-2">
                    <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">HRD</p>
                    <div class="space-y-1">
                        @if($hasHrdFeature)
                            @if($canManageHrd)
                                <a href="{{ route('hrd.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('hrd.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-chart-line text-base"></i>
                                    <span>Ringkasan HRD</span>
                                </a>
                                <a href="{{ route('employees.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('employees.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-id-badge text-base"></i>
                                    <span>Karyawan</span>
                                </a>
                            @endif
                            
                            @if($canViewAttendance)
                                <a href="{{ route('attendances.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('attendances.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-eye text-base"></i>
                                    <span>Absensi</span>
                                </a>
                            @endif

                            @if($canRequestLeave || $canApproveLeave)
                                <a href="{{ route('leave-requests.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('leave-requests.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-file-signature text-base"></i>
                                    <span>Pengajuan Ijin</span>
                                </a>
                            @endif

                            @if($canManageHrd)
                                <a href="{{ route('hrd-settings.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('hrd-settings.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-user-clock text-base"></i>
                                    <span>Pengaturan HRD</span>
                                </a>
                            @endif
                        @endif

                        @if($hasPayrollFeature && $canManagePayroll)
                            <a href="{{ route('payrolls.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('payrolls.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fas fa-file-invoice-dollar text-base"></i>
                                <span>Payroll</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- MODUL PENGGUNA --}}
            @php
                $hasUserFeature = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('users');
                $hasRoleFeature = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('roles');
                $canManageUsers = auth()->user()->can('user.manage');
                $canManageRoles = auth()->user()->can('role.manage');
            @endphp

            @if(($hasUserFeature && $canManageUsers) || ($hasRoleFeature && $canManageRoles))
                <div class="space-y-2">
                    <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Pengguna</p>
                    <div class="space-y-1">
                        @if($hasUserFeature && $canManageUsers)
                            <a href="{{ route('users.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('users.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fas fa-users text-base"></i>
                                <span>Users</span>
                            </a>
                        @endif
                        @if($hasRoleFeature && $canManageRoles)
                            <a href="{{ route('roles.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('roles.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fas fa-user-shield text-base"></i>
                                <span>Roles & Permissions</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- PENGATURAN --}}
            <div class="space-y-1">
                @feature('settings')
                    @permission('settings.view')
                        <a href="{{ route('settings.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('settings.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fas fa-cog text-base"></i>
                            <span>Pengaturan</span>
                        </a>

                        @if (! $isCentralDomain)
                            <a href="{{ route('update-history.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('update-history.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fas fa-history text-base"></i>
                                <span>History Update</span>
                            </a>
                        @endif
                    @endpermission
                @endfeature
            </div>

            {{-- TENANT (CENTRAL ONLY) --}}
            @feature('tenants')
                @permission('tenant.manage')
                    @if($isCentralDomain)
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
                                <a href="{{ route('app-updates.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('app-updates.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-cloud-upload-alt text-base"></i>
                                    <span>Update Aplikasi</span>
                                </a>
                                <a href="{{ route('tenant-settings.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('tenant-settings.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-sliders-h text-base"></i>
                                    <span>Pengaturan Tenant</span>
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="px-4 py-3 text-xs text-slate-400">
                            Modul tenant hanya tersedia di domain pusat.
                        </div>
                    @endif
                @endpermission
            @endfeature

            {{-- GARANSI --}}
            @feature('warranty')
                @if(auth()->user()->can('warranty.view') || auth()->user()->can('warranty.claim'))
                    <div class="space-y-2">
                        <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Garansi</p>
                        <div class="space-y-1">
                            @permission('warranty.view')
                                <a href="{{ route('warranties.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('warranties.index') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-shield-alt text-base"></i>
                                    <span>Daftar Garansi</span>
                                </a>
                                <a href="{{ route('warranties.reminder') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('warranties.reminder') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-bell text-base"></i>
                                    <span>Reminder Garansi</span>
                                </a>
                            @endpermission
                            @permission('warranty.claim')
                                <a href="{{ route('warranties.create') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('warranties.create') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <i class="fas fa-clipboard-check text-base"></i>
                                    <span>Klaim Garansi</span>
                                </a>
                            @endpermission
                        </div>
                    </div>
                @endif
            @endfeature
        </nav>
    </div>
</aside>
