<?php

namespace App\Services;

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

        $this->appendProductNotifications($items);
        $this->appendServiceNotifications($items);
        $this->appendPurchaseNotifications($items);
        $this->appendLeaveRequestNotifications($items);
        $this->appendEmployeePartLoanNotifications($items);
        $this->appendWarrantyNotifications($items);
        $this->appendTenantLoginNotifications($items);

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
                ->where('event', 'login')
                ->where('occurred_at', '>=', $recentSince);

            $loginCount = (clone $query)->count();

            Log::debug('Tenant login notifications queried', [
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'since' => $recentSince->toIso8601String(),
                'login_count' => $loginCount,
            ]);

            if ($loginCount === 0) {
                return;
            }

            (clone $query)
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'tenant_user_id', 'user_name', 'user_email', 'occurred_at'])
                ->each(function ($log) use (&$items, $user): void {
                    $isCurrentUser = (int) ($log->tenant_user_id ?? 0) === (int) $user->id;
                    $displayName = $isCurrentUser ? 'Anda' : ($log->user_name ?: ($log->user_email ?: 'User lain'));
                    $occurredAt = $log->occurred_at ? Carbon::parse($log->occurred_at) : null;

                    $items[] = $this->item(
                        type: 'tenant_login_'.$log->id,
                        tone: 'info',
                        icon: 'fa-right-to-bracket',
                        title: $displayName.' baru login',
                        message: $displayName.' login ke tenant ini'.($occurredAt ? ' pada '.$occurredAt->format('d M Y H:i') : '').'.',
                        url: route('dashboard'),
                        count: 1,
                        status: 'Baru login'
                    );
                });

            if ($loginCount > 5) {
                $items[] = $this->item(
                    type: 'tenant_login_more',
                    tone: 'info',
                    icon: 'fa-users',
                    title: 'Aktivitas login tenant',
                    message: 'Ada '.($loginCount - 5).' aktivitas login lagi dalam 30 menit terakhir.',
                    url: route('dashboard'),
                    count: $loginCount - 5,
                    status: '30 menit'
                );
            }
        }, 'tenant_login_notifications');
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
