<?php

namespace App\Providers;

use App\Http\Controllers\JarvisPresenceController;
use App\Http\Middleware\ApiTokenAuth;
use App\Http\Middleware\JarvisCors;
use App\Http\Middleware\JarvisTokenAuth;
use App\Http\Middleware\TouchTenantPresence;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class JarvisPresenceServiceProvider extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $router->pushMiddlewareToGroup('web', TouchTenantPresence::class);

        Route::middleware(['api', ApiTokenAuth::class])
            ->post('/api/jarvis/presence/heartbeat', [JarvisPresenceController::class, 'heartbeat'])
            ->name('jarvis.presence.heartbeat.api');

        Route::middleware(['api', JarvisCors::class])->options(
            '/api/jarvis/{any}',
            fn () => response('', 204)
        )->where('any', '.*');

        Route::prefix('api/jarvis')
            ->middleware(['api', JarvisCors::class, JarvisTokenAuth::class, 'throttle:180,1'])
            ->group(function (): void {
                Route::get('presence/health', [JarvisPresenceController::class, 'health']);
                Route::get('presence/summary', [JarvisPresenceController::class, 'summary']);
            });
    }
}
