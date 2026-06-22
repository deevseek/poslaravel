<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantRegistration;
use App\Tenancy\Models\TenantReverseEngineeringAnalysis;
use App\Tenancy\Models\TenantAuthLog;
use App\Tenancy\Models\TenantScreenshotLog;
use App\Tenancy\Models\TenantSubscriptionPayment;
use App\Tenancy\Services\TenantProvisioningService;
use App\Services\TenantSecurity\ReverseEngineeringAiAnalysisService;
use App\Tenancy\Support\TenantManager;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Throwable;

class TenantController extends Controller
{
    public function index(Request $request, TenantManager $tenantManager): View
    {
        $filters = $request->only(['search', 'status', 'plan_id']);
        $search = isset($filters['search']) ? trim((string) $filters['search']) : null;
        $status = $filters['status'] ?? null;
        $planId = $filters['plan_id'] ?? null;

        $tenantsQuery = Tenant::with(['plan', 'latestSubscription', 'registration'])
            ->when($search, function ($query, string $search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('subdomain', 'like', "%{$search}%")
                        ->orWhere('database_name', 'like', "%{$search}%");
                });
            })
            ->when($status, fn ($query, string $status) => $query->where('status', $status))
            ->when($planId, fn ($query, string $planId) => $query->where('plan_id', $planId))
            ->latest();

        $tenants = $tenantsQuery->paginate(10)->appends($filters);
        $plans = SubscriptionPlan::orderBy('price')->get();
        $tenantOptions = Tenant::query()->orderBy('name')->get(['id', 'name', 'subdomain']);
        $activeTenantsForUser = $this->resolveActiveTenantsForUser(Auth::id(), $tenantManager);
        $tenantAuthLogs = TenantAuthLog::query()
            ->with('tenant:id,name,subdomain')
            ->latest('occurred_at')
            ->limit(60)
            ->get();
        $tenantScreenshotLogs = TenantScreenshotLog::query()
            ->with('tenant:id,name,subdomain')
            ->latest('occurred_at')
            ->limit(60)
            ->get();
        $reverseEngineeringAnalyses = TenantReverseEngineeringAnalysis::query()
            ->with('tenant:id,name,subdomain')
            ->latest('risk_score')
            ->latest()
            ->limit(20)
            ->get();

        return view('tenants.index', compact('tenants', 'tenantOptions', 'activeTenantsForUser', 'plans', 'filters', 'tenantAuthLogs', 'tenantScreenshotLogs', 'reverseEngineeringAnalyses'));
    }

    public function create(): View
    {
        $plans = SubscriptionPlan::orderBy('price')->get();

        return view('tenants.create', compact('plans'));
    }

    public function officialPartners(): View
    {
        $partners = Tenant::query()
            ->where(function ($query): void {
                $query->whereNotNull('official_partner_name')
                    ->orWhereNotNull('official_partner_logo_path');
            })
            ->latest()
            ->paginate(15);

        return view('tenants.official-partners.index', compact('partners'));
    }

    public function createOfficialPartner(): View
    {
        $tenants = Tenant::query()
            ->orderBy('name')
            ->get(['id', 'name', 'subdomain']);

        return view('tenants.official-partners.create', compact('tenants'));
    }

    public function storeOfficialPartner(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'official_partner_name' => ['required', 'string', 'max:255'],
            'official_partner_logo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
        ]);

        $tenant = Tenant::findOrFail($validated['tenant_id']);

        if ($tenant->official_partner_logo_path) {
            Storage::disk('public')->delete($tenant->official_partner_logo_path);
        }

        $tenant->update([
            'official_partner_name' => $validated['official_partner_name'],
            'official_partner_logo_path' => $request->file('official_partner_logo')->store('official-partners', 'public'),
        ]);

        return redirect()
            ->route('tenants.official-partners.index')
            ->with('success', 'Official partner berhasil ditambahkan.');
    }

    public function editOfficialPartner(Tenant $tenant): View
    {
        return view('tenants.official-partners.edit', ['partner' => $tenant]);
    }

    public function updateOfficialPartner(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'official_partner_name' => ['required', 'string', 'max:255'],
            'official_partner_logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'remove_official_partner_logo' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'official_partner_name' => $validated['official_partner_name'],
        ];

        if ($request->boolean('remove_official_partner_logo') && $tenant->official_partner_logo_path) {
            Storage::disk('public')->delete($tenant->official_partner_logo_path);
            $payload['official_partner_logo_path'] = null;
        }

        if ($request->hasFile('official_partner_logo')) {
            if ($tenant->official_partner_logo_path) {
                Storage::disk('public')->delete($tenant->official_partner_logo_path);
            }

            $payload['official_partner_logo_path'] = $request->file('official_partner_logo')->store('official-partners', 'public');
        }

        $tenant->update($payload);

        return redirect()
            ->route('tenants.official-partners.index')
            ->with('success', 'Official partner berhasil diperbarui.');
    }

    public function destroyOfficialPartner(Tenant $tenant): RedirectResponse
    {
        if ($tenant->official_partner_logo_path) {
            Storage::disk('public')->delete($tenant->official_partner_logo_path);
        }

        $tenant->update([
            'official_partner_name' => null,
            'official_partner_logo_path' => null,
        ]);

        return redirect()
            ->route('tenants.official-partners.index')
            ->with('success', 'Official partner berhasil dihapus.');
    }

    public function store(Request $request, TenantProvisioningService $service): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subdomain' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:tenants,subdomain'],
            'plan_id' => ['nullable', 'exists:subscription_plans,id'],
            'admin_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'official_partner_name' => ['nullable', 'string', 'max:255'],
            'official_partner_logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
        ]);

        if ($request->hasFile('official_partner_logo')) {
            $validated['official_partner_logo_path'] = $request->file('official_partner_logo')->store('official-partners', 'public');
        }

        try {
            $service->provision($validated);
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors(['general' => 'Gagal membuat tenant. Silakan coba lagi atau hubungi administrator.']);
        }

        return redirect()->route('tenants.index')->with('success', 'Tenant berhasil dibuat.');
    }

    public function edit(Tenant $tenant): View
    {
        $plans = SubscriptionPlan::orderBy('price')->get();
        $tenant->load('latestSubscription');
        $featureOptions = config('modules.subscription_features', []);
        $defaultFeatures = $tenant->feature_overrides
            ?? $tenant->latestSubscription?->plan?->features
            ?? $tenant->plan?->features
            ?? [];

        return view('tenants.edit', compact('tenant', 'plans', 'featureOptions', 'defaultFeatures'));
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $featureOptions = config('modules.subscription_features', []);
        $featureValues = collect($featureOptions)->pluck('value')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'plan_id' => ['nullable', 'exists:subscription_plans,id'],
            'subscription_end_date' => ['nullable', 'date'],
            'auto_renew' => ['nullable', 'boolean'],
            'feature_overrides' => ['nullable', 'array'],
            'feature_overrides.*' => ['string', Rule::in($featureValues)],
            'official_partner_name' => ['nullable', 'string', 'max:255'],
            'official_partner_logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'remove_official_partner_logo' => ['nullable', 'boolean'],
        ]);

        $validated['feature_overrides'] = $validated['feature_overrides'] ?? [];

        if ($request->boolean('remove_official_partner_logo') && $tenant->official_partner_logo_path) {
            Storage::disk('public')->delete($tenant->official_partner_logo_path);
            $validated['official_partner_logo_path'] = null;
        }

        if ($request->hasFile('official_partner_logo')) {
            if ($tenant->official_partner_logo_path) {
                Storage::disk('public')->delete($tenant->official_partner_logo_path);
            }

            $validated['official_partner_logo_path'] = $request->file('official_partner_logo')->store('official-partners', 'public');
        }

        unset($validated['official_partner_logo'], $validated['remove_official_partner_logo']);

        $tenant->update($validated);
        $this->syncSubscription($tenant, $validated);

        return redirect()->route('tenants.index')->with('success', 'Tenant berhasil diperbarui.');
    }

    public function syncMigrations(): RedirectResponse
    {
        try {
            Artisan::call('tenant:migrate');
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('tenants.index')
                ->withErrors(['general' => 'Gagal menyinkronkan tabel tenant. Silakan coba lagi.']);
        }

        return redirect()
            ->route('tenants.index')
            ->with('success', 'Sinkronisasi tabel tenant berhasil dijalankan.');
    }

    public function syncRoles(): RedirectResponse
    {
        $syncAllTenants = request()->boolean('all_tenants');

        $validated = request()->validate([
            'all_tenants' => ['nullable', 'boolean'],
            'tenant_id' => [Rule::requiredIf(! $syncAllTenants), 'nullable', 'exists:tenants,id'],
        ]);

        try {
            $parameters = $syncAllTenants
                ? []
                : ['--tenant' => [$validated['tenant_id']]];

            Artisan::call('tenant:seed', $parameters);
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('tenants.index')
                ->withErrors(['general' => 'Gagal menyinkronkan role tenant. Silakan coba lagi.']);
        }

        $message = $syncAllTenants
            ? 'Sinkronisasi role tenant berhasil dijalankan untuk semua tenant.'
            : 'Sinkronisasi role tenant berhasil dijalankan untuk tenant yang dipilih.';

        return redirect()
            ->route('tenants.index')
            ->with('success', $message);
    }

    public function resetDatabase(Tenant $tenant, TenantManager $tenantManager): RedirectResponse
    {
        $tenantConnection = config('tenancy.tenant_connection', 'tenant');
        $previousDefaultConnection = config('database.default');
        $previousTenantDatabase = config("database.connections.{$tenantConnection}.database");
        $centralConnection = config('tenancy.central_connection', $previousDefaultConnection);
        $centralDatabase = config("database.connections.{$centralConnection}.database");
        $tenantDatabase = $tenant->database_name;

        if (! $tenantDatabase) {
            return redirect()
                ->route('tenants.index')
                ->withErrors(['general' => 'Database tenant tidak ditemukan. Reset dibatalkan.']);
        }

        if ($centralDatabase && $tenantDatabase === $centralDatabase) {
            return redirect()
                ->route('tenants.index')
                ->withErrors(['general' => 'Database tenant sama dengan database pusat. Reset dibatalkan untuk mencegah penghapusan data pusat.']);
        }

        try {
            $tenantManager->switchToTenantConnection($tenant);
            $connection = DB::connection($tenantConnection);
            $schema = $connection->getSchemaBuilder();
            $tables = $schema->getTableListing();
            $preserveTables = [
                'migrations',
                'users',
                'roles',
                'role_user',
                'permissions',
                'permission_role',
                'settings',
            ];

            $schema->disableForeignKeyConstraints();

            try {
                foreach ($tables as $table) {
                    if (in_array($table, $preserveTables, true)) {
                        continue;
                    }

                    $connection->table($table)->truncate();
                }
            } finally {
                $schema->enableForeignKeyConstraints();
            }
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('tenants.index')
                ->withErrors(['general' => 'Gagal mereset database tenant. Silakan coba lagi.']);
        } finally {
            config(['database.default' => $previousDefaultConnection]);
            config(["database.connections.{$tenantConnection}.database" => $previousTenantDatabase]);
            DB::purge($tenantConnection);
            DB::reconnect($previousDefaultConnection);
        }

        return redirect()
            ->route('tenants.index')
            ->with('success', "Database tenant {$tenant->name} berhasil direset.");
    }

    public function resetAdminCredentials(Tenant $tenant, TenantManager $tenantManager): RedirectResponse
    {
        $tenantConnection = config('tenancy.tenant_connection', 'tenant');
        $previousDefaultConnection = config('database.default');
        $previousTenantDatabase = config("database.connections.{$tenantConnection}.database");
        $defaultDomain = (string) config('app.domain', 'contoh.com');
        $baseResetEmail = "{$tenant->subdomain}@{$defaultDomain}";
        $resetEmail = $baseResetEmail;
        $adminUserCreated = false;

        try {
            $tenantManager->switchToTenantConnection($tenant);

            $ownerRoleId = Role::on($tenantConnection)->where('slug', 'owner')->value('id');

            $adminUser = User::on($tenantConnection)
                ->when($ownerRoleId, fn ($query) => $query->whereHas('roles', fn ($roleQuery) => $roleQuery->where('roles.id', $ownerRoleId)))
                ->orderBy('id')
                ->first();

            if (! $adminUser) {
                $adminUser = User::on($tenantConnection)->create([
                    'name' => "Admin {$tenant->name}",
                    'email' => $resetEmail,
                    'password' => 'admin123',
                ]);

                if ($ownerRoleId) {
                    $adminUser->roles()->attach($ownerRoleId);
                }

                $adminUserCreated = true;
            }

            $emailSuffix = null;
            while (User::on($tenantConnection)
                ->where('email', $resetEmail)
                ->where('id', '!=', $adminUser->id)
                ->exists()) {
                $emailSuffix = $emailSuffix === null ? "owner{$adminUser->id}" : "{$emailSuffix}1";
                $resetEmail = "{$tenant->subdomain}+{$emailSuffix}@{$defaultDomain}";
            }

            $adminUser->forceFill([
                'email' => $resetEmail,
                'password' => 'admin123',
            ])->save();
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('tenants.index')
                ->withErrors(['general' => 'Gagal mereset username/password tenant. Silakan coba lagi.']);
        } finally {
            config(['database.default' => $previousDefaultConnection]);
            config(["database.connections.{$tenantConnection}.database" => $previousTenantDatabase]);
            DB::purge($tenantConnection);
            DB::reconnect($previousDefaultConnection);
        }

        return redirect()
            ->route('tenants.index')
            ->with('success', $adminUserCreated
                ? "User admin tenant tidak ditemukan, akun baru dibuat dengan username {$resetEmail} dan password admin123."
                : "Username tenant direset ke {$resetEmail} dan password menjadi admin123.");
    }


    public function analyzeReverseEngineering(Request $request, ReverseEngineeringAiAnalysisService $service): RedirectResponse
    {
        $validated = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:180'],
        ]);

        $analyses = $service->analyzeAll((int) ($validated['days'] ?? 30));
        $flagged = $analyses->whereIn('risk_level', ['medium', 'high', 'critical'])->count();

        return redirect()
            ->route('tenants.index')
            ->with('success', "Analisis AI reverse engineering selesai untuk {$analyses->count()} tenant. {$flagged} tenant perlu review manual.");
    }

    public function authLogsFeed(Request $request): JsonResponse
    {
        $sinceInput = $request->query('since');
        $perTenant = max(5, min((int) $request->query('per_tenant', 15), 50));

        $since = null;
        if (is_string($sinceInput) && trim($sinceInput) !== '') {
            try {
                $since = Carbon::parse($sinceInput);
            } catch (Throwable) {
                $since = null;
            }
        }

        $tenantIds = Tenant::query()
            ->when($request->filled('tenant_id'), fn ($query) => $query->where('id', $request->query('tenant_id')))
            ->pluck('id');

        $logs = TenantAuthLog::query()
            ->with('tenant:id,name,subdomain')
            ->whereIn('tenant_id', $tenantIds)
            ->when($since, fn ($query) => $query->where('occurred_at', '>=', $since))
            ->latest('occurred_at')
            ->limit($tenantIds->count() * $perTenant)
            ->get()
            ->sortByDesc('occurred_at')
            ->values();

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'logs' => $logs->map(function (TenantAuthLog $log) {
                return [
                    'id' => $log->id,
                    'tenant' => [
                        'id' => $log->tenant?->id,
                        'name' => $log->tenant?->name,
                        'subdomain' => $log->tenant?->subdomain,
                    ],
                    'user' => [
                        'id' => $log->tenant_user_id,
                        'name' => $log->user_name,
                        'email' => $log->user_email,
                    ],
                    'event' => $log->event,
                    'event_label' => $log->event === 'login' ? 'Login' : 'Logout',
                    'guard' => $log->guard,
                    'ip_address' => $log->ip_address,
                    'occurred_at' => optional($log->occurred_at)->toIso8601String(),
                    'occurred_at_human' => optional($log->occurred_at)->format('d M Y H:i:s'),
                ];
            })->all(),
        ]);
    }


    public function storeScreenshotLog(Request $request): JsonResponse
    {
        $tenantManager = app(TenantManager::class);
        $tenant = $tenantManager->current() ?? $tenantManager->resolve($request);

        abort_if(! $tenant, 404);

        $validated = $request->validate([
            'detection_type' => ['nullable', 'string', 'max:80'],
            'page_url' => ['nullable', 'string', 'max:2048'],
            'route_name' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
        ]);

        $user = $request->user();
        $occurredAt = now();
        $log = TenantScreenshotLog::create([
            'tenant_id' => $tenant->id,
            'tenant_user_id' => $user?->id,
            'user_name' => $user?->name,
            'user_email' => $user?->email,
            'outlet_name' => $tenant->name,
            'route_name' => $validated['route_name'] ?? $request->route()?->getName(),
            'page_url' => $validated['page_url'] ?? $request->headers->get('referer'),
            'detection_type' => $validated['detection_type'] ?? 'print_screen_key',
            'metadata' => $validated['metadata'] ?? [],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'occurred_at' => $occurredAt,
        ]);

        return response()->json([
            'ok' => true,
            'log_id' => $log->id,
            'occurred_at' => $occurredAt->toIso8601String(),
        ], 201);
    }

    public function screenshotLogsFeed(Request $request): JsonResponse
    {
        $since = null;
        if ($request->filled('since')) {
            try {
                $since = Carbon::parse((string) $request->query('since'));
            } catch (Throwable) {
                $since = null;
            }
        }

        $logs = TenantScreenshotLog::query()
            ->with('tenant:id,name,subdomain')
            ->when($request->filled('tenant_id'), fn ($query) => $query->where('tenant_id', $request->query('tenant_id')))
            ->when($since, fn ($query) => $query->where('occurred_at', '>=', $since))
            ->latest('occurred_at')
            ->limit(60)
            ->get();

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'logs' => $logs->map(fn (TenantScreenshotLog $log) => $this->formatScreenshotLog($log))->all(),
        ]);
    }

    protected function formatScreenshotLog(TenantScreenshotLog $log): array
    {
        return [
            'id' => $log->id,
            'tenant' => [
                'id' => $log->tenant?->id,
                'name' => $log->tenant?->name,
                'subdomain' => $log->tenant?->subdomain,
            ],
            'user' => [
                'id' => $log->tenant_user_id,
                'name' => $log->user_name,
                'email' => $log->user_email,
            ],
            'outlet_name' => $log->outlet_name,
            'detection_type' => $log->detection_type,
            'route_name' => $log->route_name,
            'page_url' => $log->page_url,
            'ip_address' => $log->ip_address,
            'occurred_at' => optional($log->occurred_at)->toIso8601String(),
            'occurred_at_human' => optional($log->occurred_at)->format('d M Y H:i:s'),
        ];
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $tenantName = $tenant->name;
        $databaseName = $tenant->database_name;

        try {
            // Hapus semua record terkait tenant terlebih dahulu
            Subscription::where('tenant_id', $tenant->id)->delete();
            TenantRegistration::where('tenant_id', $tenant->id)->delete();
            TenantAuthLog::where('tenant_id', $tenant->id)->delete();
            TenantScreenshotLog::where('tenant_id', $tenant->id)->delete();
            TenantSubscriptionPayment::where('tenant_id', $tenant->id)->delete();

            // Hapus record tenant dari database central
            $tenant->delete();

            // Hapus database tenant jika ada
            if ($databaseName) {
                $centralConnection = config('tenancy.central_connection', 'mysql');
                $connection = DB::connection($centralConnection);

                // Drop database tenant
                $connection->statement("DROP DATABASE IF EXISTS `{$databaseName}`");
            }

        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('tenants.index')
                ->withErrors(['general' => 'Gagal menghapus tenant. Silakan coba lagi.']);
        }

        return redirect()
            ->route('tenants.index')
            ->with('success', "Tenant '{$tenantName}' berhasil dihapus beserta database-nya.");
    }

    protected function syncSubscription(Tenant $tenant, array $validated): void
    {
        if (! array_key_exists('plan_id', $validated) || ! $validated['plan_id']) {
            return;
        }

        $endDate = $validated['subscription_end_date'] ?? null;
        $autoRenew = (bool) ($validated['auto_renew'] ?? false);
        $status = 'active';

        if ($endDate) {
            $endDate = Carbon::parse($endDate)->endOfDay();
            if (Carbon::now()->gt($endDate)) {
                $status = 'expired';
            }
        }

        $subscription = $tenant->latestSubscription;

        if ($subscription) {
            $subscription->fill([
                'plan_id' => $validated['plan_id'],
                'end_date' => $endDate,
                'status' => $status,
                'auto_renew' => $autoRenew,
            ])->save();

            return;
        }

        Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $validated['plan_id'],
            'start_date' => now(),
            'end_date' => $endDate,
            'status' => $status,
            'auto_renew' => $autoRenew,
        ]);
    }

    protected function resolveActiveTenantsForUser(?int $userId, TenantManager $tenantManager): Collection
    {
        if (! $userId) {
            return collect();
        }

        $tenantConnection = config('tenancy.tenant_connection', 'tenant');
        $previousTenantDatabase = config("database.connections.{$tenantConnection}.database");

        $activeTenants = Tenant::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $matchedTenants = collect();

        try {
            foreach ($activeTenants as $tenant) {
                try {
                    config(["database.connections.{$tenantConnection}.database" => $tenant->database_name]);
                    DB::purge($tenantConnection);

                    $exists = DB::connection($tenantConnection)
                        ->table('users')
                        ->where('id', $userId)
                        ->exists();

                    if ($exists) {
                        $matchedTenants->push($tenant);
                    }
                } catch (Throwable $e) {
                    // Skip tenant jika database tidak tersedia
                    report($e);
                    continue;
                }
            }
        } finally {
            config(["database.connections.{$tenantConnection}.database" => $previousTenantDatabase]);
            DB::purge($tenantConnection);
            if ($tenantManager->current()) {
                $tenantManager->switchToTenantConnection($tenantManager->current());
            }
        }

        if ($matchedTenants->isEmpty()) {
            return $matchedTenants;
        }

        $latestEventsByTenantUser = [];
        $tenantOnlineStatus = [];

        TenantAuthLog::query()
            ->whereIn('tenant_id', $matchedTenants->pluck('id'))
            ->latest('occurred_at')
            ->latest('id')
            ->get(['tenant_id', 'tenant_user_id', 'event'])
            ->each(function (TenantAuthLog $log) use (&$latestEventsByTenantUser, &$tenantOnlineStatus): void {
                if (! $log->tenant_user_id) {
                    return;
                }

                $userSessionKey = $log->tenant_id.'-'.$log->tenant_user_id;

                if (array_key_exists($userSessionKey, $latestEventsByTenantUser)) {
                    return;
                }

                $latestEventsByTenantUser[$userSessionKey] = $log->event;

                if ($log->event === 'login') {
                    $tenantOnlineStatus[$log->tenant_id] = true;
                }
            });

        return $matchedTenants->map(function (Tenant $tenant) use ($tenantOnlineStatus) {
            $tenant->setAttribute('is_online', (bool) ($tenantOnlineStatus[$tenant->id] ?? false));

            return $tenant;
        });
    }
}
