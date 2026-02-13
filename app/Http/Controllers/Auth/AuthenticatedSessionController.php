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
        $user = Auth::user();

        $tenantAuthLogService->record('login', $user, $request, 'web');

        $request->session()->regenerate();

        if ($user?->hasRole('teknisi')) {
            return redirect()->route('services.index');
        }

        if ($user?->hasRole('karyawan')) {
            return redirect()->to('/attendances');
        }

        return redirect()->intended(route('dashboard'));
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
