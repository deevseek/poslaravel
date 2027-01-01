<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Finance;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Service;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use App\Observers\ModuleObserver;
use App\Support\SubscriptionFeatureGate;
use App\Support\SubscriptionFeatureService;
use App\Tenancy\Support\TenantManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (Schema::hasTable('settings')) {
            $storeTimezone = Setting::getValue(Setting::STORE_TIMEZONE, config('app.timezone'));

            if (is_string($storeTimezone) && in_array($storeTimezone, ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'], true)) {
                config(['app.timezone' => $storeTimezone]);
                date_default_timezone_set($storeTimezone);
            }
        }

        if (request()->isSecure() || request()->header('x-forwarded-proto') === 'https') {
            URL::forceScheme('https');
        }

        $this->loadMigrationsFrom([
            database_path('migrations/central'),
        ]);

        $isCentralDomain = app(TenantManager::class)->isRootCentralHost(request()->getHost());

        View::share('isCentralDomain', $isCentralDomain);

        Blade::if('permission', function ($permissions, bool $requireAll = false) {
            $user = auth()->user();

            if (! $user) {
                return false;
            }

            $featureGate = app(SubscriptionFeatureGate::class);
            $permissionList = collect(is_array($permissions) ? $permissions : [$permissions])
                ->flatMap(function (string $permission) {
                    if (str_contains($permission, '|')) {
                        return explode('|', $permission);
                    }

                    return [$permission];
                })
                ->filter()
                ->unique()
                ->values()
                ->all();

            $allowedPermissions = $featureGate->filterPermissionsForTenant($permissionList);

            if (is_array($allowedPermissions)) {
                $subscriptionControlledPermissions = collect(config('modules.subscription_feature_permissions', []))
                    ->flatMap(fn (array $permissions) => $permissions)
                    ->filter(fn ($permission) => is_string($permission) && $permission !== '')
                    ->unique()
                    ->values()
                    ->all();

                $deniedPermissions = array_diff(
                    array_intersect($permissionList, $subscriptionControlledPermissions),
                    $allowedPermissions
                );

                if ($requireAll && $deniedPermissions !== []) {
                    return false;
                }

                if (! $requireAll) {
                    $permissionList = array_values(array_filter(
                        $permissionList,
                        fn (string $permission) => ! in_array($permission, $subscriptionControlledPermissions, true)
                            || in_array($permission, $allowedPermissions, true)
                    ));

                    if ($permissionList === []) {
                        return false;
                    }
                }
            }

            return $requireAll
                ? $user->hasPermission($permissionList)
                : $user->hasAnyPermission($permissionList);
        });

        Blade::if('feature', function (string $feature) {
            return app(SubscriptionFeatureService::class)->hasFeature($feature);
        });

        $moduleObserver = ModuleObserver::class;

        foreach ([
            Attendance::class,
            Category::class,
            Customer::class,
            Employee::class,
            Finance::class,
            LeaveRequest::class,
            Payroll::class,
            Product::class,
            Purchase::class,
            Service::class,
            StockMovement::class,
            Supplier::class,
            Transaction::class,
            User::class,
            Warranty::class,
            WarrantyClaim::class,
        ] as $model) {
            $model::observe($moduleObserver);
        }
    }
}
