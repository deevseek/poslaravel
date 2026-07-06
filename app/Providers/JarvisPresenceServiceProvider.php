<?php

namespace App\Providers;

use App\Http\Controllers\JarvisPresenceController;
use App\Http\Middleware\JarvisCors;
use App\Http\Middleware\JarvisTokenAuth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class JarvisPresenceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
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
