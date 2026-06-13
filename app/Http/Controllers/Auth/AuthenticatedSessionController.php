<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Tenancy\Services\TenantAuthLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, TenantAuthLogService $tenantAuthLogService): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $loginEvent = $tenantAuthLogService->record('login', Auth::user(), $request, 'web');

        if ($loginEvent) {
            $request->session()->flash('tenant_login_realtime_event', $loginEvent);
        }

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request, TenantAuthLogService $tenantAuthLogService): RedirectResponse
    {
        $tenantAuthLogService->record('logout', Auth::guard('web')->user(), $request, 'web');

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
