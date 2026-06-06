<?php

namespace App\Tenancy\Services;

use App\Events\LandingGrowthUpdated;
use App\Tenancy\Models\LandingPageSeoSetting;
use App\Tenancy\Models\LandingPageVisit;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class LandingGrowthService
{
    public const VISITOR_COOKIE = 'central_landing_visitor';

    public function trackVisit(Request $request): LandingPageVisit
    {
        $visitorUuid = $this->visitorUuid($request);
        Cookie::queue(self::VISITOR_COOKIE, $visitorUuid, 60 * 24 * 365);

        $visit = LandingPageVisit::create([
            'visitor_uuid' => $visitorUuid,
            'session_hash' => $request->hasSession() ? hash('sha256', $request->session()->getId()) : null,
            'ip_hash' => $request->ip() ? hash('sha256', $request->ip()) : null,
            'path' => '/' . ltrim($request->path(), '/'),
            'query_string' => $request->getQueryString(),
            'referrer' => $request->headers->get('referer'),
            'utm_source' => $request->query('utm_source'),
            'utm_medium' => $request->query('utm_medium'),
            'utm_campaign' => $request->query('utm_campaign'),
            'device_type' => $this->detectDevice((string) $request->userAgent()),
            'browser' => $this->detectBrowser((string) $request->userAgent()),
            'user_agent' => $request->userAgent(),
            'subscription_plan_id' => $request->integer('paket_id') ?: null,
        ]);

        LandingGrowthUpdated::dispatch('visit.created', $visit);

        return $visit;
    }

    public function markRegistrationConversion(Request $request, TenantRegistration $registration): void
    {
        $visitorUuid = $this->visitorUuid($request);

        $conversionAttributes = [
            'subscription_plan_id' => $registration->plan_id,
            'tenant_registration_id' => $registration->id,
            'conversion_type' => $registration->payment_amount <= 0 ? 'voucher_subscription' : 'registration_checkout',
            'converted_at' => now(),
        ];

        $landingVisitId = $request->integer('landing_visit_id');
        if ($landingVisitId) {
            LandingPageVisit::query()
                ->whereKey($landingVisitId)
                ->update($conversionAttributes);
        }

        LandingPageVisit::query()
            ->where('visitor_uuid', $visitorUuid)
            ->whereNull('tenant_registration_id')
            ->latest()
            ->limit(10)
            ->update($conversionAttributes);

        $visit = LandingPageVisit::query()
            ->where('visitor_uuid', $visitorUuid)
            ->when($landingVisitId, fn ($query) => $query->whereKey($landingVisitId))
            ->latest()
            ->first();

        if ($visit) {
            LandingGrowthUpdated::dispatch('visit.converted', $visit);
        }
    }

    public function activeSeoSetting(): LandingPageSeoSetting
    {
        $setting = LandingPageSeoSetting::query()
            ->where('is_active', true)
            ->latest('last_optimized_at')
            ->latest()
            ->first();

        return $setting ?: $this->autoOptimizeSeo();
    }

    public function autoOptimizeSeo(): LandingPageSeoSetting
    {
        $bestPlan = SubscriptionPlan::query()
            ->where('show_on_landing', true)
            ->orderBy('price')
            ->first();
        $tenantCount = Tenant::query()->where('status', 'active')->count();
        $keywords = collect([
            'aplikasi kasir servis hp',
            'software manajemen servis',
            'pos multi tenant',
            'aplikasi toko sparepart',
            $bestPlan ? 'paket ' . Str::lower($bestPlan->name) : null,
        ])->filter()->values()->all();

        LandingPageSeoSetting::query()->update(['is_active' => false]);

        return LandingPageSeoSetting::create([
            'meta_title' => sprintf('%s - Aplikasi Kasir & Servis Siap Langganan', config('app.name', 'POS Dealer')),
            'meta_description' => sprintf(
                'Kelola servis, stok, kasir, pelanggan, dan laporan bisnis dalam satu sistem. %s tenant aktif membuktikan proses langganan cepat dan mudah.',
                number_format($tenantCount, 0, ',', '.')
            ),
            'keywords' => $keywords,
            'canonical_url' => config('app.url'),
            'hero_badge' => $tenantCount > 0 ? sprintf('%s bisnis sudah percaya', number_format($tenantCount, 0, ',', '.')) : 'Sistem Manajemen Servis #1 di Indonesia',
            'hero_cta' => $bestPlan ? 'Mulai langganan paket ' . $bestPlan->name : 'Mulai Langganan Sekarang',
            'structured_data' => $this->structuredData($bestPlan),
            'optimization_notes' => [
                'title' => 'Meta title menonjolkan kata kunci kasir, servis, dan intensi langganan.',
                'description' => 'Meta description memakai social proof tenant aktif dan manfaat operasional.',
                'cta' => 'CTA diarahkan ke paket landing termurah/teratas agar pengunjung cepat mengambil keputusan.',
            ],
            'last_optimized_at' => now(),
            'is_active' => true,
        ]);
    }

    public function dashboardMetrics(int $days = 30): array
    {
        $since = now()->subDays($days - 1)->startOfDay();
        $visits = LandingPageVisit::query()->where('created_at', '>=', $since);
        $totalVisits = (clone $visits)->count();
        $uniqueVisitors = (clone $visits)->distinct('visitor_uuid')->count('visitor_uuid');
        $conversions = (clone $visits)->whereNotNull('converted_at')->distinct('tenant_registration_id')->count('tenant_registration_id');

        return [
            'days' => $days,
            'total_visits' => $totalVisits,
            'unique_visitors' => $uniqueVisitors,
            'conversions' => $conversions,
            'conversion_rate' => $uniqueVisitors > 0 ? round(($conversions / $uniqueVisitors) * 100, 2) : 0,
            'daily' => $this->dailySeries($since),
            'sources' => $this->sourceBreakdown($since),
            'devices' => $this->deviceBreakdown($since),
        ];
    }

    public function realtimePayload(string $type, LandingPageVisit $visit): array
    {
        $visit->loadMissing(['plan:id,name', 'registration:id,name,email,status']);

        return [
            'type' => $type,
            'visit' => $this->serializeVisit($visit),
            'metrics_by_days' => collect([7, 14, 30, 60, 90])
                ->mapWithKeys(fn (int $days) => [$days => $this->serializeMetrics($this->dashboardMetrics($days))])
                ->all(),
            'broadcasted_at' => now()->toIso8601String(),
        ];
    }

    protected function serializeMetrics(array $metrics): array
    {
        return [
            'days' => $metrics['days'],
            'total_visits' => $metrics['total_visits'],
            'unique_visitors' => $metrics['unique_visitors'],
            'conversions' => $metrics['conversions'],
            'conversion_rate' => $metrics['conversion_rate'],
            'daily' => $metrics['daily']->map(fn ($row) => [
                'date' => $row->date,
                'visits' => (int) $row->visits,
                'visitors' => (int) $row->visitors,
                'conversions' => (int) $row->conversions,
            ])->values()->all(),
            'sources' => $metrics['sources']->map(fn ($row) => [
                'source' => $row->source,
                'visits' => (int) $row->visits,
                'conversions' => (int) $row->conversions,
            ])->values()->all(),
            'devices' => $metrics['devices']->map(fn ($row) => [
                'device' => $row->device,
                'visits' => (int) $row->visits,
            ])->values()->all(),
        ];
    }

    protected function serializeVisit(LandingPageVisit $visit): array
    {
        return [
            'id' => $visit->id,
            'created_at' => $visit->created_at?->toIso8601String(),
            'created_at_label' => $visit->created_at?->translatedFormat('d M Y H:i'),
            'source' => $visit->utm_source ?: 'direct',
            'device_type' => $visit->device_type ?: 'unknown',
            'browser' => $visit->browser ?: 'Lainnya',
            'plan_name' => $visit->plan?->name,
            'registration_name' => $visit->registration?->name,
        ];
    }

    protected function visitorUuid(Request $request): string
    {
        $candidate = $request->cookie(self::VISITOR_COOKIE);

        return is_string($candidate) && Str::isUuid($candidate) ? $candidate : (string) Str::uuid();
    }

    protected function detectDevice(string $userAgent): string
    {
        return match (true) {
            Str::contains(Str::lower($userAgent), ['mobile', 'android', 'iphone']) => 'mobile',
            Str::contains(Str::lower($userAgent), ['tablet', 'ipad']) => 'tablet',
            default => 'desktop',
        };
    }

    protected function detectBrowser(string $userAgent): string
    {
        return match (true) {
            Str::contains($userAgent, 'Edg/') => 'Edge',
            Str::contains($userAgent, 'Chrome/') => 'Chrome',
            Str::contains($userAgent, 'Safari/') => 'Safari',
            Str::contains($userAgent, 'Firefox/') => 'Firefox',
            default => 'Lainnya',
        };
    }

    protected function structuredData(?SubscriptionPlan $plan): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => config('app.name', 'POS Dealer'),
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'offers' => [
                '@type' => 'Offer',
                'price' => $plan ? (string) round((float) $plan->discounted_price) : '0',
                'priceCurrency' => 'IDR',
            ],
        ];
    }

    protected function dailySeries($since): Collection
    {
        return LandingPageVisit::query()
            ->selectRaw('DATE(created_at) as date, COUNT(*) as visits, COUNT(DISTINCT visitor_uuid) as visitors, COUNT(DISTINCT tenant_registration_id) as conversions')
            ->where('created_at', '>=', $since)
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    protected function sourceBreakdown($since): Collection
    {
        return LandingPageVisit::query()
            ->selectRaw("COALESCE(NULLIF(utm_source, ''), 'direct') as source, COUNT(*) as visits, COUNT(DISTINCT tenant_registration_id) as conversions")
            ->where('created_at', '>=', $since)
            ->groupBy('source')
            ->orderByDesc('visits')
            ->limit(8)
            ->get();
    }

    protected function deviceBreakdown($since): Collection
    {
        return LandingPageVisit::query()
            ->selectRaw("COALESCE(device_type, 'unknown') as device, COUNT(*) as visits")
            ->where('created_at', '>=', $since)
            ->groupBy('device')
            ->orderByDesc('visits')
            ->get();
    }
}
