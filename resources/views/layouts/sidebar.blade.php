@php
    use App\Models\Setting;

    $storeName = Setting::getValue(Setting::STORE_NAME, config('app.name'));
@endphp

<div x-cloak x-show="sidebarOpen" class="app-overlay fixed inset-0 z-40 lg:hidden" @click="sidebarOpen = false"></div>

<aside class="app-sidebar fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full transform flex-col transition duration-200 ease-in-out lg:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
    <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5 dark:border-slate-800">
        <a href="{{ request()->routeIs('contributor.*') ? route('contributor.dashboard') : route('dashboard') }}" class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-sm"><x-application-logo class="h-8 w-8 rounded-xl bg-white p-1" /></span>
            <div>
                <p class="text-sm font-semibold uppercase app-nav-text">{{ $storeName }}</p>
                <p class="text-xs app-nav-muted">Komputer & Service</p>
            </div>
        </a>
        <button type="button" class="app-nav-btn rounded-lg p-2 lg:hidden" @click="sidebarOpen = false">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="min-h-0 flex-1 overflow-y-auto px-4 py-6">
        <nav class="space-y-6">
            @if(request()->routeIs('contributor.*'))
                <div class="space-y-1">
                    <a href="{{ route('contributor.dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('contributor.dashboard') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                        <i class="fas fa-chart-pie text-base"></i>
                        <span>Dashboard Contributor</span>
                    </a>
                    <a href="{{ route('contributor.pricelists.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('contributor.pricelists.*') && !request()->routeIs('contributor.pricelists.share') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                        <i class="fas fa-list-check text-base"></i>
                        <span>Pricelist Gateway</span>
                    </a>
                    <a href="{{ route('contributor.pricelists.share') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('contributor.pricelists.share') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                        <i class="fas fa-share-nodes text-base"></i>
                        <span>Share Pricelist</span>
                    </a>
                    @if(auth()->user()?->hasRole('admin-contributor'))
                        <a href="{{ route('contributor.users.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('contributor.users.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-users text-base"></i>
                            <span>Manajemen User</span>
                        </a>
                        <a href="{{ route('contributor.roles.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('contributor.roles.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-user-shield text-base"></i>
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
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('dashboard') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                        <i class="fas fa-chart-line text-base"></i>
                        <span>Dashboard</span>
                    </a>
                @endif


                @if(app(\App\Support\SubscriptionFeatureService::class)->hasFeature('pos') && app(\App\Support\SubscriptionFeatureService::class)->hasFeature('service') && !app(\App\Support\SubscriptionFeatureService::class)->hasFeature('printing'))
                    <a href="{{ route('pricelist-gateway.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('pricelist-gateway.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                        <i class="fas fa-list-check text-base"></i>
                        <span>Pricelist Gateway</span>
                    </a>
                @endif

                @feature('pos')
                    @permission('pos.access')
                        <a href="{{ route('pos.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('pos.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-receipt text-base"></i>
                            <span>Point of Sales</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('service')
                    @permission('service.access')
                        <a href="{{ route('services.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('services.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-tools text-base"></i>
                            <span>Servis</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('customers')
                    @permission('customer.manage')
                        <a href="{{ route('customers.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('customers.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-user text-base"></i>
                            <span>Customers</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('suppliers')
                    @permission('supplier.manage')
                        <a href="{{ route('suppliers.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('suppliers.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-truck text-base"></i>
                            <span>Suppliers</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('product')
                    @permission('inventory.view')
                        <a href="{{ route('categories.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('categories.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-tags text-base"></i>
                            <span>Kategori</span>
                        </a>
                        <a href="{{ route('products.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('products.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-boxes text-base"></i>
                            <span>Produk</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('purchase')
                    @permission('purchase.view')
                        <a href="{{ route('purchases.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('purchases.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-shopping-cart text-base"></i>
                            <span>Pembelian</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('stock')
                    @permission('inventory.view')
                        <a href="{{ route('stock-movements.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('stock-movements.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-dolly text-base"></i>
                            <span>Pergerakan Stok</span>
                        </a>
                    @endpermission
                @endfeature

                @feature('finance')
                    @permission('finance.view')
                        <a href="{{ route('finances.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('finances.index') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-coins text-base"></i>
                            <span>Keuangan</span>
                        </a>
                    @endpermission
                @endfeature
                @if(app(\App\Support\SubscriptionFeatureService::class)->hasFeature('finance') || app(\App\Support\SubscriptionFeatureService::class)->hasFeature('debt_receivable_report'))
                    @permission('finance.debt_report')
                        <a href="{{ route('finances.debt-report') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('finances.debt-report') || request()->routeIs('finances.debt-report.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-file-invoice-dollar text-base"></i>
                            <span>Laporan Hutang Piutang</span>
                        </a>
                    @endpermission
                @endif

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
                    <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] app-nav-muted">Percetakan</p>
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
                            <a href="{{ route('printing.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('printing.index') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-tachometer-alt text-base"></i>
                                <span>Dashboard</span>
                            </a>
                        @endif
                        @if($canViewPrintingOrders)
                            <a href="{{ route('printing.orders.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('printing.orders.*') || request()->routeIs('printing.show') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-shopping-bag text-base"></i>
                                <span>Pesanan</span>
                            </a>
                        @endif
                        @if($canManagePrintingMaster)
                                        <a href="{{ route('printing.master.products.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('printing.master.products.index') || request()->routeIs('printing.products.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-box-open text-base"></i>
                                            <span>Produk / Layanan</span>
                                        </a>
                                        <a href="{{ route('printing.master.materials.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('printing.master.materials.index') || request()->routeIs('printing.materials.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-layer-group text-base"></i>
                                            <span>Bahan</span>
                                        </a>
                                        <a href="{{ route('printing.master.sizes.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('printing.master.sizes.index') || request()->routeIs('printing.sizes.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-ruler-combined text-base"></i>
                                            <span>Ukuran</span>
                                        </a>
                                        <a href="{{ route('printing.master.finishings.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('printing.master.finishings.index') || request()->routeIs('printing.finishings.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-magic text-base"></i>
                                            <span>Finishing</span>
                                        </a>
                        @endif
                        @if($canManagePrintingProduction)
                                        <a href="{{ route('printing.production.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('printing.production.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-industry text-base"></i>
                                            <span>Produksi</span>
                                        </a>
                        @endif
                        @if($canManagePrintingPayments)
                                        <a href="{{ route('printing.payments.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('printing.payments.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-wallet text-base"></i>
                                            <span>Pembayaran</span>
                                        </a>
                                        <a href="{{ route('printing.invoices.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('printing.invoices.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-file-invoice text-base"></i>
                                            <span>Nota / Invoice</span>
                                        </a>
                        @endif
                        @if($canViewPrintingReports)
                                        <a href="{{ route('printing.reports') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('printing.reports') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                            <i class="fas fa-chart-bar text-base"></i>
                                            <span>Laporan</span>
                                        </a>
                        @endif
                    </div>
                </div>
            @endif


            @feature('photobook')
                <div class="space-y-2">
                    <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] app-nav-muted">Photo Book</p>
                    <div class="space-y-1">
                        <a href="{{ route('photobook.dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('photobook.dashboard') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-tachometer-alt text-base"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="{{ route('photobook.products.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('photobook.products.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-box-open text-base"></i>
                            <span>Produk</span>
                        </a>
                        <a href="{{ route('photobook.orders.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('photobook.orders.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-shopping-bag text-base"></i>
                            <span>Pesanan</span>
                        </a>
                        <a href="{{ route('photobook.design.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('photobook.design.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-pencil-ruler text-base"></i>
                            <span>Revisi Desain</span>
                        </a>
                        <a href="{{ route('photobook.production.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('photobook.production.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-industry text-base"></i>
                            <span>Produksi</span>
                        </a>
                        <a href="{{ route('photobook.shipping.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('photobook.shipping.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-truck text-base"></i>
                            <span>Pengiriman</span>
                        </a>
                        <a href="{{ route('photobook.reports.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('photobook.reports.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-chart-bar text-base"></i>
                            <span>Laporan</span>
                        </a>
                        <a href="{{ route('photobook.settings.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('photobook.settings.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-cog text-base"></i>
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
                    <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] app-nav-muted">HRD</p>
                    <div class="space-y-1">
                        @if($hasHrdFeature)
                            @if($canManageHrd)
                                <a href="{{ route('hrd.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('hrd.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-chart-line text-base"></i>
                                    <span>Ringkasan HRD</span>
                                </a>
                                <a href="{{ route('employees.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('employees.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-id-badge text-base"></i>
                                    <span>Karyawan</span>
                                </a>
                            @endif
                            
                            @if($canViewAttendance)
                                <a href="{{ route('attendances.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('attendances.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-eye text-base"></i>
                                    <span>Absensi</span>
                                </a>
                            @endif

                            @if($hasPayrollFeature && $canManagePayroll)
                                <a href="{{ route('payrolls.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('payrolls.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-file-invoice-dollar text-base"></i>
                                    <span>Payroll</span>
                                </a>
                            @endif


                            @if($hasKasbonFeature && $canViewKasbon)
                                <a href="{{ route('kasbon.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('kasbon.index') || request()->routeIs('kasbon.create') || request()->routeIs('kasbon.show') || request()->routeIs('kasbon.edit') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-hand-holding-usd text-base"></i>
                                    <span>Data Kasbon</span>
                                </a>
                                @if($canReportKasbon)
                                    <a href="{{ route('kasbon.report') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('kasbon.report') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                        <i class="fas fa-chart-pie text-base"></i>
                                        <span>Laporan Kasbon</span>
                                    </a>
                                @endif
                            @endif

                            @if($canRequestLeave || $canApproveLeave)
                                <a href="{{ route('leave-requests.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('leave-requests.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-file-signature text-base"></i>
                                    <span>Pengajuan Ijin</span>
                                </a>
                            @endif



                            @if($hasEmployeePartLoanFeature && $canViewEmployeePartLoan)
                                <a href="{{ route('employee-part-loans.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('employee-part-loans.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-tools text-base"></i>
                                    <span>Bon Sparepart Karyawan</span>
                                </a>
                            @endif

                            @if($canManageHrd)
                                <a href="{{ route('hrd-settings.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('hrd-settings.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-user-clock text-base"></i>
                                    <span>Pengaturan HRD</span>
                                </a>
                            @endif
                        @endif

                        @if($hasKasbonFeature && $canViewKasbon && ! $hasHrdFeature)
                            <a href="{{ route('kasbon.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('kasbon.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-hand-holding-usd text-base"></i>
                                <span>Kasbon</span>
                            </a>
                        @endif

                        @if($hasEmployeePartLoanFeature && $canViewEmployeePartLoan && ! $hasHrdFeature)
                            <a href="{{ route('employee-part-loans.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('employee-part-loans.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-tools text-base"></i>
                                <span>Bon Sparepart Karyawan</span>
                            </a>
                        @endif

                        @if(! $hasHrdFeature && $hasPayrollFeature && $canManagePayroll)
                            <a href="{{ route('payrolls.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('payrolls.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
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
                    <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] app-nav-muted">Pengguna</p>
                    <div class="space-y-1">
                        @if($hasUserFeature && $canManageUsers)
                            <a href="{{ route('users.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('users.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                <i class="fas fa-users text-base"></i>
                                <span>Users</span>
                            </a>
                        @endif
                        @if($hasRoleFeature && $canManageRoles)
                            <a href="{{ route('roles.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('roles.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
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
                        <a href="{{ route('settings.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('settings.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                            <i class="fas fa-cog text-base"></i>
                            <span>Pengaturan</span>
                        </a>

                        @if (! $isCentralDomain)
                            <a href="{{ route('update-history.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('update-history.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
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
                            <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] app-nav-muted">Tenant</p>
                            <div class="space-y-1">
                                <a href="{{ route('tenants.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('tenants.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-building text-base"></i>
                                    <span>Daftar Tenant</span>
                                </a>
                                <a href="{{ route('tenant-registrations.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('tenant-registrations.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-file-signature text-base"></i>
                                    <span>Pendaftaran Tenant</span>
                                </a>
                                <a href="{{ route('subscription-plans.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('subscription-plans.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-box text-base"></i>
                                    <span>Manajemen Paket</span>
                                </a>
                                <a href="{{ route('vouchers.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('vouchers.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-ticket-alt text-base"></i>
                                    <span>Management Voucher</span>
                                </a>
                                <a href="{{ route('app-updates.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('app-updates.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-cloud-upload-alt text-base"></i>
                                    <span>Update Aplikasi</span>
                                </a>
                                <a href="{{ route('landing-growth.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('landing-growth.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-chart-line text-base"></i>
                                    <span>Landing Growth & SEO</span>
                                </a>
                                <a href="{{ route('tenant-settings.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('tenant-settings.*') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-sliders-h text-base"></i>
                                    <span>Pengaturan Tenant</span>
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="px-4 py-3 text-xs app-nav-muted">
                            Modul tenant hanya tersedia di domain pusat.
                        </div>
                    @endif
                @endpermission
            @endfeature

            {{-- GARANSI --}}
            @feature('warranty')
                @if(auth()->user()->can('warranty.view') || auth()->user()->can('warranty.claim'))
                    <div class="space-y-2">
                        <p class="px-4 text-xs font-semibold uppercase tracking-[0.2em] app-nav-muted">Garansi</p>
                        <div class="space-y-1">
                            @permission('warranty.view')
                                <a href="{{ route('warranties.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('warranties.index') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-shield-alt text-base"></i>
                                    <span>Daftar Garansi</span>
                                </a>
                                <a href="{{ route('warranties.reminder') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('warranties.reminder') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-bell text-base"></i>
                                    <span>Reminder Garansi</span>
                                </a>
                            @endpermission
                            @permission('warranty.claim')
                                <a href="{{ route('warranties.create') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('warranties.create') ? 'app-sidebar-item-active' : 'app-sidebar-item' }}">
                                    <i class="fas fa-clipboard-check text-base"></i>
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

    <div class="border-t border-slate-200 p-4 dark:border-slate-800">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="app-btn-ghost w-full justify-start rounded-xl px-4 py-3 text-sm">
                <i class="fas fa-sign-out-alt text-red-500"></i>
                <span>Logout</span>
            </button>
        </form>
    </div>

</aside>
