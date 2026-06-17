<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ContributorPricelist;
use App\Models\EmployeePartLoan;
use App\Models\LeaveRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Service;
use App\Models\Warranty;
use App\Tenancy\Support\TenantManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class NotificationCenterService
{
    private const LOW_STOCK_LIMIT = 5;
    private const MAX_ITEMS = 10;

    public function summary(): array
    {
        $items = [];

        $this->appendAttendanceNotifications($items);
        $this->appendProductNotifications($items);
        $this->appendServiceNotifications($items);
        $this->appendPurchaseNotifications($items);
        $this->appendLeaveRequestNotifications($items);
        $this->appendEmployeePartLoanNotifications($items);
        $this->appendWarrantyNotifications($items);
        $this->appendTenantLoginNotifications($items);
        $this->appendPricelistGatewayNotifications($items);

        $total = collect($items)->sum(fn (array $item): int => (int) ($item['count'] ?? 1));

        return [
            'total' => $total,
            'items' => array_slice($items, 0, self::MAX_ITEMS),
        ];
    }

    private function appendProductNotifications(array &$items): void
    {
        if (! $this->canSee('inventory.view')) {
            return;
        }

        $this->safely(function () use (&$items): void {
            $stockOutCount = Product::query()->where('stock', '<=', 0)->count();

            if ($stockOutCount > 0) {
                $items[] = $this->item(
                    type: 'stock_out',
                    tone: 'danger',
                    icon: 'fa-box-open',
                    title: 'Produk stok habis',
                    message: 'Ada '.$stockOutCount.' produk stok habis.',
                    url: route('products.index', ['stock_scope' => 'out_of_stock']),
                    count: $stockOutCount,
                    status: 'Butuh restock'
                );
            }

            Product::query()
                ->where('stock', '>', 0)
                ->where('stock', '<=', self::LOW_STOCK_LIMIT)
                ->orderBy('stock')
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'stock'])
                ->each(function (Product $product) use (&$items): void {
                    $items[] = $this->item(
                        type: 'stock_low',
                        tone: 'warning',
                        icon: 'fa-boxes-stacked',
                        title: 'Stok menipis',
                        message: 'Stok '.$product->name.' menipis, sisa '.$product->stock.'.',
                        url: route('products.index'),
                        count: 1,
                        status: 'Sisa '.$product->stock
                    );
                });
        }, 'product_notifications');
    }

    private function appendServiceNotifications(array &$items): void
    {
        if (! $this->canSee('service.access')) {
            return;
        }

        $this->safely(function () use (&$items): void {
            $waitingCount = Service::query()->where('status', Service::STATUS_MENUNGGU)->count();

            if ($waitingCount > 0) {
                $items[] = $this->item(
                    type: 'service_waiting',
                    tone: 'info',
                    icon: 'fa-screwdriver-wrench',
                    title: 'Service menunggu',
                    message: 'Ada '.$waitingCount.' service menunggu pengerjaan.',
                    url: route('services.index', ['status' => Service::STATUS_MENUNGGU]),
                    count: $waitingCount,
                    status: 'Menunggu'
                );
            }

            $completedCount = Service::query()->where('status', Service::STATUS_SELESAI)->count();

            if ($completedCount > 0) {
                $items[] = $this->item(
                    type: 'service_completed',
                    tone: 'success',
                    icon: 'fa-circle-check',
                    title: 'Service selesai',
                    message: 'Ada '.$completedCount.' service selesai belum diambil.',
                    url: route('services.index', ['status' => Service::STATUS_SELESAI]),
                    count: $completedCount,
                    status: 'Belum diambil'
                );
            }
        }, 'service_notifications');
    }

    private function appendPurchaseNotifications(array &$items): void
    {
        if (! $this->canSee('purchase.view')) {
            return;
        }

        $this->safely(function () use (&$items): void {
            $debtQuery = Purchase::query()->where('payment_status', Purchase::STATUS_DEBT);
            $debtCount = (clone $debtQuery)->count();

            if ($debtCount === 0) {
                return;
            }

            $debtTotal = (float) (clone $debtQuery)->sum('total_amount');

            $items[] = $this->item(
                type: 'purchase_debt',
                tone: 'danger',
                icon: 'fa-file-invoice-dollar',
                title: 'Hutang supplier',
                message: 'Hutang supplier belum lunas '.$this->formatRupiah($debtTotal).'. Ada '.$debtCount.' pembelian belum lunas.',
                url: route('purchases.index'),
                count: $debtCount,
                status: 'Belum lunas'
            );
        }, 'purchase_notifications');
    }

    private function appendLeaveRequestNotifications(array &$items): void
    {
        if (! $this->canSee('leave.approve')) {
            return;
        }

        $this->safely(function () use (&$items): void {
            $pendingCount = LeaveRequest::query()->where('status', 'pending')->count();

            if ($pendingCount > 0) {
                $items[] = $this->item(
                    type: 'leave_request_pending',
                    tone: 'warning',
                    icon: 'fa-calendar-check',
                    title: 'Pengajuan izin pending',
                    message: 'Ada '.$pendingCount.' pengajuan izin menunggu persetujuan.',
                    url: route('leave-requests.index'),
                    count: $pendingCount,
                    status: 'Pending approval'
                );
            }
        }, 'leave_request_notifications');
    }

    private function appendEmployeePartLoanNotifications(array &$items): void
    {
        if (! $this->canSee('employee_part_loan.view')) {
            return;
        }

        $this->safely(function () use (&$items): void {
            $pendingCount = EmployeePartLoan::query()
                ->where('status', EmployeePartLoan::STATUS_PENDING)
                ->count();

            if ($pendingCount > 0) {
                $items[] = $this->item(
                    type: 'employee_part_loan_pending',
                    tone: 'warning',
                    icon: 'fa-clipboard-list',
                    title: 'Bon sparepart pending',
                    message: 'Ada '.$pendingCount.' bon sparepart menunggu approval.',
                    url: route('employee-part-loans.index'),
                    count: $pendingCount,
                    status: 'Pending approval'
                );
            }

            $unpaidQuery = EmployeePartLoan::query()
                ->whereIn('status', [EmployeePartLoan::STATUS_ISSUED, EmployeePartLoan::STATUS_PARTIALLY_PAID])
                ->where('remaining_amount', '>', 0);
            $unpaidCount = (clone $unpaidQuery)->count();

            if ($unpaidCount === 0) {
                return;
            }

            $remainingTotal = (float) (clone $unpaidQuery)->sum('remaining_amount');

            $items[] = $this->item(
                type: 'employee_part_loan_unpaid',
                tone: 'danger',
                icon: 'fa-money-bill-wave',
                title: 'Bon sparepart belum lunas',
                message: 'Bon sparepart belum lunas '.$this->formatRupiah($remainingTotal).'.',
                url: route('employee-part-loans.index'),
                count: $unpaidCount,
                status: 'Belum lunas'
            );
        }, 'employee_part_loan_notifications');
    }

    private function appendWarrantyNotifications(array &$items): void
    {
        if (! $this->canSee('warranty.view')) {
            return;
        }

        $this->safely(function () use (&$items): void {
            $expiringCount = Warranty::query()
                ->where('status', Warranty::STATUS_ACTIVE)
                ->whereDate('end_date', '>=', now()->toDateString())
                ->whereDate('end_date', '<=', now()->addDays(7)->toDateString())
                ->count();

            if ($expiringCount > 0) {
                $items[] = $this->item(
                    type: 'warranty_expiring',
                    tone: 'info',
                    icon: 'fa-shield-halved',
                    title: 'Garansi hampir habis',
                    message: 'Ada '.$expiringCount.' garansi akan habis dalam 7 hari.',
                    url: route('warranties.index'),
                    count: $expiringCount,
                    status: '7 hari ke depan'
                );
            }
        }, 'warranty_notifications');
    }

    private function appendAttendanceNotifications(array &$items): void
    {
        if (! $this->canSee('attendance.manage')) {
            return;
        }

        $this->safely(function () use (&$items): void {
            $today = now()->toDateString();
            $query = Attendance::query()
                ->with('employee:id,name')
                ->whereDate('attendance_date', $today);

            $attendanceCount = (clone $query)->count();

            if ($attendanceCount === 0) {
                return;
            }

            (clone $query)
                ->orderByDesc('check_in_time')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'employee_id', 'attendance_date', 'check_in_time', 'status', 'late_minutes'])
                ->each(function (Attendance $attendance) use (&$items): void {
                    $employeeName = $attendance->employee?->name ?? 'Karyawan';
                    $isLate = $attendance->status === 'Terlambat' || (int) ($attendance->late_minutes ?? 0) > 0;
                    $punctualityStatus = $isLate ? 'Terlambat' : 'Tepat waktu';
                    $lateText = $isLate
                        ? ' terlambat '.(int) $attendance->late_minutes.' menit'
                        : ' tepat waktu';

                    $items[] = $this->item(
                        type: 'attendance_'.$attendance->id,
                        tone: $isLate ? 'warning' : 'success',
                        icon: $isLate ? 'fa-clock' : 'fa-user-check',
                        title: $employeeName.' sudah absen',
                        message: $employeeName.' absen masuk pukul '.$attendance->check_in_time.' dan'.$lateText.'.',
                        url: route('attendances.index', [
                            'period_type' => 'harian',
                            'date' => optional($attendance->attendance_date)->toDateString() ?? now()->toDateString(),
                            'employee_id' => $attendance->employee_id,
                        ]),
                        count: 1,
                        status: $punctualityStatus
                    );
                });

            if ($attendanceCount > 5) {
                $items[] = $this->item(
                    type: 'attendance_more',
                    tone: 'info',
                    icon: 'fa-users',
                    title: 'Absensi hari ini',
                    message: 'Ada '.($attendanceCount - 5).' karyawan lain yang sudah absen hari ini.',
                    url: route('attendances.index', [
                        'period_type' => 'harian',
                        'date' => $today,
                    ]),
                    count: $attendanceCount - 5,
                    status: 'Sudah absen'
                );
            }
        }, 'attendance_notifications');
    }

    private function appendTenantLoginNotifications(array &$items): void
    {
        $tenantManager = app(TenantManager::class);
        $tenant = $tenantManager->current() ?? $tenantManager->resolve(request());
        $user = auth()->user();

        if (! $tenant || ! $user) {
            Log::debug('Tenant login notifications skipped', [
                'has_tenant' => (bool) $tenant,
                'has_user' => (bool) $user,
                'host' => request()->getHost(),
            ]);

            return;
        }

        $this->safely(function () use (&$items, $tenant, $user): void {
            $centralConnection = config('tenancy.central_connection', config('database.default'));
            $recentSince = now()->subMinutes(30);

            $query = DB::connection($centralConnection)
                ->table('tenant_auth_logs')
                ->where('tenant_id', $tenant->id)
                ->whereIn('event', ['login', 'logout'])
                ->where('occurred_at', '>=', $recentSince);

            $authActivityCount = (clone $query)->count();

            if ($authActivityCount === 0) {
                return;
            }

            (clone $query)
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'tenant_user_id', 'user_name', 'user_email', 'event', 'occurred_at'])
                ->each(function ($log) use (&$items, $user): void {
                    $isCurrentUser = (int) ($log->tenant_user_id ?? 0) === (int) $user->id;
                    $displayName = $isCurrentUser ? 'Anda' : ($log->user_name ?: ($log->user_email ?: 'User lain'));
                    $occurredAt = $log->occurred_at ? Carbon::parse($log->occurred_at) : null;

                    $items[] = $this->item(
                        type: 'tenant_auth_'.$log->id,
                        tone: $log->event === 'login' ? 'info' : 'warning',
                        icon: $log->event === 'login' ? 'fa-right-to-bracket' : 'fa-right-from-bracket',
                        title: $displayName.' baru '.($log->event === 'login' ? 'login' : 'logout'),
                        message: $displayName.' '.($log->event === 'login' ? 'login ke' : 'logout dari').' tenant ini'.($occurredAt ? ' pada '.$occurredAt->format('d M Y H:i') : '').'.',
                        url: route('dashboard'),
                        count: 1,
                        status: 'Belum dibaca'
                    );
                });

            if ($authActivityCount > 5) {
                $items[] = $this->item(
                    type: 'tenant_auth_more',
                    tone: 'info',
                    icon: 'fa-users',
                    title: 'Aktivitas login/logout tenant',
                    message: 'Ada '.($authActivityCount - 5).' aktivitas login/logout lagi dalam 30 menit terakhir.',
                    url: route('dashboard'),
                    count: $authActivityCount - 5,
                    status: 'Belum dibaca'
                );
            }
        }, 'tenant_login_notifications');
    }

    private function appendPricelistGatewayNotifications(array &$items): void
    {
        $user = auth()->user();

        if (! $user || ! (method_exists($user, 'hasRole') && $user->hasRole(['admin', 'owner', 'marketing', 'kasir']))) {
            return;
        }

        $this->safely(function () use (&$items): void {
            $updatedSince = now()->subDay();
            $changeQuery = ContributorPricelist::query()
                ->whereIn('unit', ['UP', 'DOWN'])
                ->where('created_at', '>=', $updatedSince);

            $changeCount = (clone $changeQuery)->count();

            if ($changeCount === 0) {
                return;
            }

            $upCount = (clone $changeQuery)->where('unit', 'UP')->count();
            $downCount = (clone $changeQuery)->where('unit', 'DOWN')->count();
            $latestChange = (clone $changeQuery)
                ->latest()
                ->first(['id', 'importer_name', 'product_name', 'unit', 'price', 'created_at']);

            $messageParts = [];

            if ($upCount > 0) {
                $messageParts[] = $upCount.' harga naik';
            }

            if ($downCount > 0) {
                $messageParts[] = $downCount.' harga turun';
            }

            $latestText = $latestChange
                ? ' Update terbaru: '.$latestChange->importer_name.' - '.$latestChange->product_name.' ('.$this->formatRupiah((float) $latestChange->price).').'
                : '';

            $items[] = $this->item(
                type: 'pricelist_gateway_updates_'.($latestChange?->id ?? now()->timestamp),
                tone: $upCount > 0 ? 'warning' : 'success',
                icon: $upCount > 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down',
                title: 'Update Pricelist Gateway',
                message: 'Ada '.implode(' dan ', $messageParts).' dalam 24 jam terakhir.'.$latestText,
                url: route('pricelist-gateway.index', ['price_change' => $upCount > 0 ? 'UP' : 'DOWN']),
                count: $changeCount,
                status: '24 jam terakhir'
            );
        }, 'pricelist_gateway_notifications');
    }

    private function item(
        string $type,
        string $tone,
        string $icon,
        string $title,
        string $message,
        string $url,
        int $count,
        string $status
    ): array {
        return compact('type', 'tone', 'icon', 'title', 'message', 'url', 'count', 'status');
    }

    private function canSee(string $permission): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole(['admin', 'owner'])) {
            return true;
        }

        if (method_exists($user, 'hasPermission') && $user->hasPermission($permission)) {
            return true;
        }

        return Gate::allows($permission) || (method_exists($user, 'can') && $user->can($permission));
    }

    private function safely(callable $callback, string $context = 'notification'): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            report($e);

            if (app()->environment('local')) {
                logger()->warning('Notification Center error: '.$context, [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);
            }
        }
    }

    private function formatRupiah(float|int $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}
