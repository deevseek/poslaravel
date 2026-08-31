@php
    use App\Models\Setting;

    $storeName = Setting::getValue(Setting::STORE_NAME, config('app.name'));
@endphp

<div x-cloak x-show="sidebarOpen" class="app-overlay fixed inset-0 z-40 lg:hidden" @click="sidebarOpen = false"></div>

<aside class="app-sidebar fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full transform flex-col border-r border-slate-200 bg-white transition duration-200 ease-in-out dark:border-slate-800 dark:bg-slate-950 lg:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
    <div class="px-3 pb-3 pt-3">
        <div class="app-sidebar-logo-card flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <a href="{{ request()->routeIs('contributor.*') ? route('contributor.dashboard') : route('dashboard') }}" class="flex min-w-0 items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-sm shadow-blue-500/20"><x-application-logo class="h-8 w-8 rounded-xl bg-white p-1" /></span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold uppercase tracking-wide text-slate-900 dark:text-slate-100">{{ $storeName }}</p>
                    <p class="mt-0.5 truncate text-xs font-medium text-slate-500 dark:text-slate-400">Komputer & Service</p>
                </div>
            </a>
            <button type="button" class="app-nav-btn ml-2 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl p-2 lg:hidden" @click="sidebarOpen = false" aria-label="Tutup sidebar">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>
    </div>

    <div class="app-sidebar-scroll min-h-0 flex-1 overflow-y-auto px-3 pb-4 pt-2">
        <nav class="space-y-5">
            @if(request()->routeIs('contributor.*'))
                <div class="space-y-1">
                    <a href="{{ route('contributor.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('contributor.dashboard') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                        <i class="fas fa-chart-pie w-5 shrink-0 text-center text-base"></i>
                        <span>Dashboard Contributor</span>
                    </a>
                    <a href="{{ route('contributor.pricelists.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('contributor.pricelists.*') && !request()->routeIs('contributor.pricelists.share') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                        <i class="fas fa-list-check w-5 shrink-0 text-center text-base"></i>
                        <span>Pricelist Gateway</span>
                    </a>
                    <a href="{{ route('contributor.pricelists.share') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('contributor.pricelists.share') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                        <i class="fas fa-share-nodes w-5 shrink-0 text-center text-base"></i>
                        <span>Share Pricelist</span>
                    </a>
                    @if(auth()->user()?->hasRole('admin-contributor'))
                        <a href="{{ route('contributor.users.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('contributor.users.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-users w-5 shrink-0 text-center text-base"></i>
                            <span>Manajemen User</span>
                        </a>
                        <a href="{{ route('contributor.roles.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('contributor.roles.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-user-shield w-5 shrink-0 text-center text-base"></i>
                            <span>Manajemen Role</span>
                        </a>
                    @endif
                </div>
            @else
            {{-- MENU UTAMA --}}
            <div class="space-y-1">
                @php
                    $canViewDashboardMenu = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('dashboard')
                        && auth()->user()?->can('dashboard.view');
                @endphp

                @if($canViewDashboardMenu)
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                        <i class="fas fa-chart-line w-5 shrink-0 text-center text-base"></i>
                        <span>Dashboard</span>
                    </a>
                @endif


                @if(app(\App\Support\SubscriptionFeatureService::class)->hasFeature('pos') && app(\App\Support\SubscriptionFeatureService::class)->hasFeature('service') && !app(\App\Support\SubscriptionFeatureService::class)->hasFeature('printing'))
                    <a href="{{ route('pricelist-gateway.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('pricelist-gateway.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                        <i class="fas fa-list-check w-5 shrink-0 text-center text-base"></i>
                        <span>Pricelist Gateway</span>
                    </a>
                @endif

                @feature('pos')
                    @permission('pos.access')
                        <a href="{{ route('pos.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('pos.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-receipt w-5 shrink-0 text-center text-base"></i>
                            <span>Point of Sales</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('sales_report')
                    @permission('sales_report.view')
                        <a href="{{ route('sales-reports.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('sales-reports.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-chart-column w-5 shrink-0 text-center text-base"></i>
                            <span>Laporan Penjualan Sales</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('service')
                    @permission('service.access')
                        <a href="{{ route('services.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('services.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-tools w-5 shrink-0 text-center text-base"></i>
                            <span>Servis</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('customers')
                    @permission('customer.manage')
                        <a href="{{ route('customers.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('customers.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-user w-5 shrink-0 text-center text-base"></i>
                            <span>Customers</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('suppliers')
                    @permission('supplier.manage')
                        <a href="{{ route('suppliers.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('suppliers.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-truck w-5 shrink-0 text-center text-base"></i>
                            <span>Suppliers</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('product')
                    @permission('inventory.view')
                        <a href="{{ route('categories.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('categories.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-tags w-5 shrink-0 text-center text-base"></i>
                            <span>Kategori</span>
                        </a>
                        <a href="{{ route('products.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('products.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-boxes w-5 shrink-0 text-center text-base"></i>
                            <span>Produk</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('purchase')
                    @permission('purchase.view')
                        <a href="{{ route('purchases.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('purchases.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-shopping-cart w-5 shrink-0 text-center text-base"></i>
                            <span>Pembelian</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('stock')
                    @permission('inventory.view')
                        <a href="{{ route('stock-movements.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('stock-movements.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-dolly w-5 shrink-0 text-center text-base"></i>
                            <span>Pergerakan Stok</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('finance')
                    @permission('finance.view')
                        <a href="{{ route('finances.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('finances.index') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-coins w-5 shrink-0 text-center text-base"></i>
                            <span>Keuangan</span>
                        </a>
                    @endpermission
                @endfeature


                @if(app(\App\Support\SubscriptionFeatureService::class)->hasFeature('finance') || app(\App\Support\SubscriptionFeatureService::class)->hasFeature('debt_receivable_report'))
                    @permission('finance.debt_report')
                        <a href="{{ route('finances.debt-report') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('finances.debt-report') || request()->routeIs('finances.debt-report.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-file-invoice-dollar w-5 shrink-0 text-center text-base"></i>
                            <span>Laporan Utang Piutang</span>
                        </a>
                    @endpermission
                @endif

                @feature('shipping')
                    @permission('shipping.view')
                        <p class="mt-6 px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">Pengiriman</p>
                        <a href="{{ route('shipments.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('shipments.*') || request()->routeIs('jnt-area-mappings.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-truck-fast w-5 shrink-0 text-center text-base"></i>
                            <span>Pengiriman</span>
                        </a>
                        <a href="{{ route('shipping-wallet.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('shipping-wallet.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-wallet w-5 shrink-0 text-center text-base"></i>
                            <span>Saldo Pengiriman</span>
                        </a>
                    @endpermission
                @endfeature


            {{-- MODUL HRD --}}
            @php
                $hasHrdFeature = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('hrd');
                $hasPayrollFeature = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('payroll');
                $hasKasbonFeature = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('kasbon');
                $hasEmployeePartLoanFeature = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('employee_part_loan');
                $canManageHrd = auth()->user()->can('hrd.manage');
                $canViewAttendance = auth()->user()->can('attendance.manage') || auth()->user()->can('hrd.manage');
                $canRequestLeave = auth()->user()->can('leave.request');
                $canApproveLeave = auth()->user()->can('leave.approve');
                $canManagePayroll = auth()->user()->can('payroll.manage');
                $canViewKasbon = auth()->user()->can('kasbon.view');
                $canReportKasbon = auth()->user()->can('kasbon.report');
                $canViewEmployeePartLoan = auth()->user()->can('employee_part_loan.view');
                $hasPrintingFeature = app(\App\Support\SubscriptionFeatureService::class)->hasFeature('printing');
                $canAccessPrinting = auth()->user()->can('printing.access');
            @endphp

            @if($hasPrintingFeature && $canAccessPrinting)
                <div class="space-y-2">
                    <p class="mt-6 px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">Percetakan</p>
                    <div class="space-y-1">
                        @php
                            $canViewPrintingDashboard = auth()->user()->can('print.dashboard.view');
                            $canViewPrintingOrders = auth()->user()->can('print.order.view');
                            $canManagePrintingMaster = auth()->user()->can('print.master.manage');
                            $canManagePrintingProduction = auth()->user()->can('print.production.manage');
                            $canManagePrintingPayments = auth()->user()->can('print.payment.manage');
                            $canViewPrintingReports = auth()->user()->can('print.report.view');
                        @endphp

                        @if($canViewPrintingDashboard)
                            <a href="{{ route('printing.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('printing.index') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-tachometer-alt w-5 shrink-0 text-center text-base"></i>
                                <span>Dashboard</span>
                            </a>
                        @endif
                        @if($canViewPrintingOrders)
                            <a href="{{ route('printing.orders.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('printing.orders.*') || request()->routeIs('printing.show') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-shopping-bag w-5 shrink-0 text-center text-base"></i>
                                <span>Pesanan</span>
                            </a>
                        @endif
                        @if($canManagePrintingMaster)
                                        <a href="{{ route('printing.master.products.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('printing.master.products.index') || request()->routeIs('printing.products.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-box-open w-5 shrink-0 text-center text-base"></i>
                                            <span>Produk / Layanan</span>
                                        </a>
                                        <a href="{{ route('printing.master.materials.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('printing.master.materials.index') || request()->routeIs('printing.materials.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-layer-group w-5 shrink-0 text-center text-base"></i>
                                            <span>Bahan</span>
                                        </a>
                                        <a href="{{ route('printing.master.sizes.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('printing.master.sizes.index') || request()->routeIs('printing.sizes.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-ruler-combined w-5 shrink-0 text-center text-base"></i>
                                            <span>Ukuran</span>
                                        </a>
                                        <a href="{{ route('printing.master.finishings.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('printing.master.finishings.index') || request()->routeIs('printing.finishings.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-magic w-5 shrink-0 text-center text-base"></i>
                                            <span>Finishing</span>
                                        </a>
                        @endif
                        @if($canManagePrintingProduction)
                                        <a href="{{ route('printing.production.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('printing.production.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-industry w-5 shrink-0 text-center text-base"></i>
                                            <span>Produksi</span>
                                        </a>
                        @endif
                        @if($canManagePrintingPayments)
                                        <a href="{{ route('printing.payments.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('printing.payments.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-wallet w-5 shrink-0 text-center text-base"></i>
                                            <span>Pembayaran</span>
                                        </a>
                                        <a href="{{ route('printing.invoices.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('printing.invoices.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-file-invoice w-5 shrink-0 text-center text-base"></i>
                                            <span>Nota / Invoice</span>
                                        </a>
                        @endif
                        @if($canViewPrintingReports)
                                        <a href="{{ route('printing.reports') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('printing.reports') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-chart-bar w-5 shrink-0 text-center text-base"></i>
                                            <span>Laporan</span>
                                        </a>
                        @endif
                    </div>
                </div>
            @endif


            @feature('photobook')
                <div class="space-y-2">
                    <p class="mt-6 px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">Photo Book</p>
                    <div class="space-y-1">
                        <a href="{{ route('photobook.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('photobook.dashboard') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-tachometer-alt w-5 shrink-0 text-center text-base"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="{{ route('photobook.products.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('photobook.products.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-box-open w-5 shrink-0 text-center text-base"></i>
                            <span>Produk</span>
                        </a>
                        <a href="{{ route('photobook.orders.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('photobook.orders.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-shopping-bag w-5 shrink-0 text-center text-base"></i>
                            <span>Pesanan</span>
                        </a>
                        <a href="{{ route('photobook.design.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('photobook.design.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-pencil-ruler w-5 shrink-0 text-center text-base"></i>
                            <span>Revisi Desain</span>
                        </a>
                        <a href="{{ route('photobook.production.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('photobook.production.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-industry w-5 shrink-0 text-center text-base"></i>
                            <span>Produksi</span>
                        </a>
                        <a href="{{ route('photobook.shipping.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('photobook.shipping.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-truck w-5 shrink-0 text-center text-base"></i>
                            <span>Pengiriman</span>
                        </a>
                        <a href="{{ route('photobook.reports.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('photobook.reports.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-chart-bar w-5 shrink-0 text-center text-base"></i>
                            <span>Laporan</span>
                        </a>
                        <a href="{{ route('photobook.settings.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('photobook.settings.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-cog w-5 shrink-0 text-center text-base"></i>
                            <span>Pengaturan</span>
                        </a>
                    </div>
                </div>
            @endfeature

            @if(
                ($hasHrdFeature && ($canManageHrd || $canViewAttendance || $canRequestLeave || $canApproveLeave))
                || ($hasPayrollFeature && $canManagePayroll)
                || ($hasKasbonFeature && $canViewKasbon)
                || ($hasEmployeePartLoanFeature && $canViewEmployeePartLoan)
            )
                <div class="space-y-2">
                    <p class="mt-6 px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">HRD</p>
                    <div class="space-y-1">
                        @if($hasHrdFeature)
                            @if($canManageHrd)
                                <a href="{{ route('hrd.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('hrd.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-chart-line w-5 shrink-0 text-center text-base"></i>
                                    <span>Ringkasan HRD</span>
                                </a>
                                <a href="{{ route('employees.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('employees.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-id-badge w-5 shrink-0 text-center text-base"></i>
                                    <span>Karyawan</span>
                                </a>
                            @endif
                            
                            @if($canViewAttendance)
                                <a href="{{ route('attendances.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('attendances.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-eye w-5 shrink-0 text-center text-base"></i>
                                    <span>Absensi</span>
                                </a>
                            @endif

                            @if($hasPayrollFeature && $canManagePayroll)
                                <a href="{{ route('payrolls.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('payrolls.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-file-invoice-dollar w-5 shrink-0 text-center text-base"></i>
                                    <span>Payroll</span>
                                </a>
                            @endif


                            @if($hasKasbonFeature && $canViewKasbon)
                                <a href="{{ route('kasbon.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('kasbon.index') || request()->routeIs('kasbon.create') || request()->routeIs('kasbon.show') || request()->routeIs('kasbon.edit') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-hand-holding-usd w-5 shrink-0 text-center text-base"></i>
                                    <span>Data Kasbon</span>
                                </a>
                                @if($canReportKasbon)
                                    <a href="{{ route('kasbon.report') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('kasbon.report') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                        <i class="fas fa-chart-pie w-5 shrink-0 text-center text-base"></i>
                                        <span>Laporan Kasbon</span>
                                    </a>
                                @endif
                            @endif

                            @if($canRequestLeave || $canApproveLeave)
                                <a href="{{ route('leave-requests.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('leave-requests.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-file-signature w-5 shrink-0 text-center text-base"></i>
                                    <span>Pengajuan Ijin</span>
                                </a>
                            @endif



                            @if($hasEmployeePartLoanFeature && $canViewEmployeePartLoan)
                                <a href="{{ route('employee-part-loans.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('employee-part-loans.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-tools w-5 shrink-0 text-center text-base"></i>
                                    <span>Bon Barang</span>
                                </a>
                            @endif

                            @if($canManageHrd)
                                <a href="{{ route('hrd-settings.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('hrd-settings.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-user-clock w-5 shrink-0 text-center text-base"></i>
                                    <span>Pengaturan HRD</span>
                                </a>
                            @endif
                        @endif

                        @if($hasKasbonFeature && $canViewKasbon && ! $hasHrdFeature)
                            <a href="{{ route('kasbon.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('kasbon.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-hand-holding-usd w-5 shrink-0 text-center text-base"></i>
                                <span>Kasbon</span>
                            </a>
                        @endif

                        @if($hasEmployeePartLoanFeature && $canViewEmployeePartLoan && ! $hasHrdFeature)
                            <a href="{{ route('employee-part-loans.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('employee-part-loans.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-tools w-5 shrink-0 text-center text-base"></i>
                                <span>Bon Barang</span>
                            </a>
                        @endif

                        @if(! $hasHrdFeature && $hasPayrollFeature && $canManagePayroll)
                            <a href="{{ route('payrolls.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('payrolls.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-file-invoice-dollar w-5 shrink-0 text-center text-base"></i>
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
                    <p class="mt-6 px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">Pengguna</p>
                    <div class="space-y-1">
                        @if($hasUserFeature && $canManageUsers)
                            <a href="{{ route('users.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('users.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-users w-5 shrink-0 text-center text-base"></i>
                                <span>Users</span>
                            </a>
                        @endif
                        @if($hasRoleFeature && $canManageRoles)
                            <a href="{{ route('roles.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('roles.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-user-shield w-5 shrink-0 text-center text-base"></i>
                                <span>Roles & Permissions</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- REFERRAL TENANT --}}
            @if (! $isCentralDomain)
                @php
                    $tenantManager = app(\App\Tenancy\Support\TenantManager::class);
                    $currentTenant = $tenantManager->current() ?? $tenantManager->resolve(request());
                    $canViewTenantReferral = auth()->user()?->can('tenant.referral.view') ?? false;
                    $hasActiveTenantReferral = $currentTenant?->referral_enabled
                        && $currentTenant?->referral_status === 'active'
                        && filled($currentTenant?->referral_code);
                @endphp

                @if($canViewTenantReferral && $hasActiveTenantReferral)
                    <div class="space-y-2">
                        <p class="mt-6 px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">Referral</p>
                        <div class="space-y-1">
                            <a href="{{ route('tenant-referrals.my') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('tenant-referrals.my') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-share-alt w-5 shrink-0 text-center text-base"></i>
                                <span>Referral Saya</span>
                            </a>
                        </div>
                    </div>
                @endif
            @endif

            {{-- PENGATURAN --}}
            <div class="space-y-1">
                @feature('settings')
                    @permission('settings.view')
                        <a href="{{ route('settings.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('settings.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-cog w-5 shrink-0 text-center text-base"></i>
                            <span>Pengaturan</span>
                        </a>

                        @if (! $isCentralDomain)
                            <a href="{{ route('update-history.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('update-history.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-history w-5 shrink-0 text-center text-base"></i>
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
                            <p class="mt-6 px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">Tenant</p>
                            <div class="space-y-1">
                                <a href="{{ route('tenants.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('tenants.index', 'tenants.create', 'tenants.edit') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-building w-5 shrink-0 text-center text-base"></i>
                                    <span>Daftar Tenant</span>
                                </a>
                                <a href="{{ route('tenant-registrations.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('tenant-registrations.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-file-signature w-5 shrink-0 text-center text-base"></i>
                                    <span>Pendaftaran Tenant</span>
                                </a>
                                <a href="{{ route('tenants.shipping-report.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('tenants.shipping-report.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-boxes-packing w-5 shrink-0 text-center text-base"></i>
                                    <span>Laporan Pengiriman Tenant</span>
                                </a>
                                <a href="{{ route('tenants.official-partners.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('tenants.official-partners.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-handshake w-5 shrink-0 text-center text-base"></i>
                                    <span>Official Partner</span>
                                </a>
                                <a href="{{ route('subscription-plans.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('subscription-plans.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-box w-5 shrink-0 text-center text-base"></i>
                                    <span>Manajemen Paket</span>
                                </a>
                                <a href="{{ route('vouchers.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('vouchers.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-ticket-alt w-5 shrink-0 text-center text-base"></i>
                                    <span>Management Voucher</span>
                                </a>
                                <a href="{{ route('app-updates.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('app-updates.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-cloud-upload-alt w-5 shrink-0 text-center text-base"></i>
                                    <span>Update Aplikasi</span>
                                </a>
                                <a href="{{ route('landing-growth.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('landing-growth.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-chart-line w-5 shrink-0 text-center text-base"></i>
                                    <span>Landing Growth & SEO</span>
                                </a>
                                <a href="{{ route('tenant-referrals.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('tenant-referrals.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-share-nodes w-5 shrink-0 text-center text-base"></i>
                                    <span>Referral Tenant</span>
                                </a>
                                <a href="{{ route('tenant-referral-withdrawals.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('tenant-referral-withdrawals.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-money-bill-transfer w-5 shrink-0 text-center text-base"></i>
                                    <span>Withdraw Referral</span>
                                </a>
                                <a href="{{ route('admin.shipping-wallets.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.shipping-wallets.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-wallet w-5 shrink-0 text-center text-base"></i>
                                    <span>Saldo Pengiriman Tenant</span>
                                </a>
                                <a href="{{ route('tenant-settings.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('tenant-settings.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-sliders-h w-5 shrink-0 text-center text-base"></i>
                                    <span>Pengaturan Tenant</span>
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-medium text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                            Modul tenant hanya tersedia di domain pusat.
                        </div>
                    @endif
                @endpermission
            @endfeature

            {{-- GARANSI --}}
            @feature('warranty')
                @if(auth()->user()->can('warranty.view') || auth()->user()->can('warranty.claim'))
                    <div class="space-y-2">
                        <p class="mt-6 px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">Garansi</p>
                        <div class="space-y-1">
                            @permission('warranty.view')
                                <a href="{{ route('warranties.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('warranties.index') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-shield-alt w-5 shrink-0 text-center text-base"></i>
                                    <span>Daftar Garansi</span>
                                </a>
                                <a href="{{ route('warranties.reminder') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('warranties.reminder') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-bell w-5 shrink-0 text-center text-base"></i>
                                    <span>Reminder Garansi</span>
                                </a>
                            @endpermission
                            @permission('warranty.claim')
                                <a href="{{ route('warranties.create') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('warranties.create') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-clipboard-check w-5 shrink-0 text-center text-base"></i>
                                    <span>Klaim Garansi</span>
                                </a>
                            @endpermission
                        </div>
                    </div>
                @endif
            @endfeature
            @endif
        </nav>
    </div>

    <div class="border-t border-slate-200 bg-white/95 p-3 dark:border-slate-800 dark:bg-slate-950/95">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="app-sidebar-logout flex w-full items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-red-600 transition hover:border-red-100 hover:bg-red-50 hover:text-red-700 dark:border-slate-800 dark:bg-slate-900 dark:text-red-400 dark:hover:border-red-500/25 dark:hover:bg-red-500/10 dark:hover:text-red-300">
                <i class="fas fa-sign-out-alt w-5 shrink-0 text-center text-base text-red-500 dark:text-red-400"></i>
                <span>Logout</span>
            </button>
        </form>
    </div>

</aside>
