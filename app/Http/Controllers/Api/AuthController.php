<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SubscriptionStatus;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantManager;
use App\Tenancy\Services\TenantAuthLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private TenantManager $tenantManager)
    {
    }

    public function resolveTenant(Request $request): JsonResponse
    {
        if (! $this->tenantManager->isCentralHost($request->getHost())) {
            return response()->json([
                'status' => false,
                'message' => 'Resolver hanya tersedia pada central domain.',
            ], 403);
        }

        $validated = $request->validate([
            'tenant' => ['required', 'string', 'max:255'],
        ]);

        $identifier = $this->normalizeTenantIdentifier($validated['tenant']);

        $tenant = Tenant::query()
            ->where('status', 'active')
            ->where('subdomain', $identifier)
            ->first();

        if (! $tenant) {
            return response()->json([
                'status' => false,
                'message' => 'Tenant tidak ditemukan atau tidak aktif.',
            ], 404);
        }

        $tenantDomain = $tenant->subdomain.'.'.config('app.domain');
        $apiBaseDomain = (string) config('app.api_base_domain', config('app.domain'));
        $apiDomain = $tenant->subdomain.'.'.$apiBaseDomain;

        return response()->json([
            'status' => true,
            'domain' => $tenantDomain,
            'api_url' => 'https://'.$apiDomain.'/api/v1',
        ]);
    }

    private function normalizeTenantIdentifier(string $candidate): string
    {
        $candidate = trim(Str::lower($candidate));

        if (Str::startsWith($candidate, ['http://', 'https://'])) {
            $candidate = (string) parse_url($candidate, PHP_URL_HOST);
        }

        foreach ((array) Config::get('tenancy.central_domains', []) as $baseDomain) {
            $baseDomain = trim(Str::lower((string) $baseDomain));

            if ($baseDomain === '' || ! Str::endsWith($candidate, '.'.$baseDomain)) {
                continue;
            }

            return (string) Str::before($candidate, '.'.$baseDomain);
        }

        return $candidate;
    }

    public function login(Request $request, TenantAuthLogService $tenantAuthLogService): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 401);
        }

        $token = Str::random(60);
        $user->forceFill([
            'api_token' => hash('sha256', $token),
        ])->save();

        $tenantAuthLogService->record('login', $user, $request, 'api');

        $tenant = app(TenantManager::class)->current() ?? app(TenantManager::class)->resolve($request);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
            'subscription' => $tenant ? SubscriptionStatus::array($tenant) : null,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }

    public function logout(Request $request, TenantAuthLogService $tenantAuthLogService): JsonResponse
    {
        $user = $request->user();

        $tenantAuthLogService->record('logout', $user, $request, 'api');

        if ($user) {
            $user->forceFill(['api_token' => null])->save();
        }

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }
}
