<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

use App\Http\Middleware\CentralDomain;
use App\Http\Middleware\ApiTokenAuth;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RequireFeature;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\EnsureContributor;
use App\Http\Middleware\DesignerRoleMiddleware;
use App\Http\Middleware\DesignerPortalAuthMiddleware;
use App\Http\Middleware\DesignerAdminAccessMiddleware;
use App\Http\Middleware\PhotobookCustomerAuth;
use App\Tenancy\Middleware\EnsureSubscriptionActive;
use App\Tenancy\Middleware\InitializeTenant;
use App\Tenancy\Middleware\RestrictExpiredSubscriptionAccess;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        channels: __DIR__.'/../routes/channels.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'central.domain' => CentralDomain::class,
            'api.token' => ApiTokenAuth::class,
            'feature' => RequireFeature::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'tenant' => InitializeTenant::class,
            'subscription.active' => EnsureSubscriptionActive::class,
            'subscription.restrict' => RestrictExpiredSubscriptionAccess::class,
            'contributor' => EnsureContributor::class,
            'designer.role' => DesignerRoleMiddleware::class,
            'designer.portal' => DesignerPortalAuthMiddleware::class,
            'designer.admin.access' => DesignerAdminAccessMiddleware::class,
            'photobook.customer' => PhotobookCustomerAuth::class,
        ]);

        $middleware->web(prepend: [
            InitializeTenant::class,
        ]);

        $middleware->group('web', [
            InitializeTenant::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            ValidateCsrfToken::class,
            SubstituteBindings::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'midtrans/shipping-deposit/webhook',
        ]);

        $middleware->api(prepend: [
            InitializeTenant::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $exception, Request $request) {
            $statusCode = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : null;
            $isForbidden = $statusCode === 403;
            $isPrintOrderStore = $request->routeIs('printing.orders.store');

            if (! $isForbidden || ! $isPrintOrderStore) {
                return null;
            }

            $user = $request->user();
            $isTargetRole = $user?->hasRole(['customer-support', 'kasir']) ?? false;

            if (! $isTargetRole) {
                return null;
            }

            Log::warning('403 saat simpan pesanan percetakan.', [
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'roles' => $user?->roles()->pluck('slug')->all(),
                'permission_checked' => 'print.order.create',
                'route_name' => $request->route()?->getName(),
                'method' => $request->method(),
                'path' => $request->path(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return null;
        });
    })->create();
