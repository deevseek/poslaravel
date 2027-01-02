<?php

namespace App\Tenancy\Services;

use App\Events\LandingGrowthUpdated;
use App\Support\Realtime;
use App\Tenancy\Models\LandingPageSeoSetting;
use App\Tenancy\Models\LandingPageVisit;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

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

        Realtime::send(new LandingGrowthUpdated('visit.created', $visit));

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
            Realtime::send(new LandingGrowthUpdated('visit.converted', $visit));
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
        $plans = SubscriptionPlan::query()
            ->where('show_on_landing', true)
            ->orderBy('price')
            ->get();
        $bestPlan = $plans->first();
        $tenantCount = Tenant::query()->where('status', 'active')->count();
        $metrics = $this->serializeMetrics($this->dashboardMetrics(30));
        $trafficSignals = $this->trafficSignals($metrics);
        $fallback = $this->buildRuleBasedSeoOptimization($bestPlan, $tenantCount, $trafficSignals);
        $optimization = $this->buildAiSeoOptimization($plans, $tenantCount, $metrics, $trafficSignals) ?? $fallback;
        $optimization = $this->normalizeSeoOptimization($optimization, $fallback);

        LandingPageSeoSetting::query()->update(['is_active' => false]);

        return LandingPageSeoSetting::create([
            'meta_title' => $optimization['meta_title'],
            'meta_description' => $optimization['meta_description'],
            'keywords' => $optimization['keywords'],
            'canonical_url' => config('app.url'),
            'hero_badge' => $optimization['hero_badge'],
            'hero_cta' => $optimization['hero_cta'],
            'structured_data' => $this->structuredData($bestPlan),
            'optimization_notes' => $optimization['optimization_notes'],
            'last_optimized_at' => now(),
            'is_active' => true,
        ]);
    }

    /**
     * @param  Collection<int, SubscriptionPlan>  $plans
     * @param  array<string, mixed>  $metrics
     * @param  array<string, mixed>  $trafficSignals
     * @return array<string, mixed>|null
     */
    protected function buildAiSeoOptimization(Collection $plans, int $tenantCount, array $metrics, array $trafficSignals): ?array
    {
        $apiKey = config('services.openai.api_key');
        $model = config('services.openai.model', 'gpt-5.2');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            return null;
        }

        $schema = [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'meta_title' => ['type' => 'string', 'maxLength' => 70],
                'meta_description' => ['type' => 'string', 'maxLength' => 170],
                'keywords' => ['type' => 'array', 'items' => ['type' => 'string'], 'minItems' => 4, 'maxItems' => 8],
                'hero_badge' => ['type' => 'string', 'maxLength' => 90],
                'hero_cta' => ['type' => 'string', 'maxLength' => 60],
                'optimization_notes' => [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'properties' => [
                        'ai_source' => ['type' => 'string'],
                        'effectiveness_score' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
                        'latest_check' => ['type' => 'string'],
                        'traffic_signal' => ['type' => 'string'],
                        'recommendation' => ['type' => 'string'],
                        'why_effective' => ['type' => 'string'],
                        'next_experiment' => ['type' => 'string'],
                    ],
                    'required' => ['ai_source', 'effectiveness_score', 'latest_check', 'traffic_signal', 'recommendation', 'why_effective', 'next_experiment'],
                ],
            ],
            'required' => ['meta_title', 'meta_description', 'keywords', 'hero_badge', 'hero_cta', 'optimization_notes'],
        ];

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout((int) config('services.openai.timeout', 20))
                ->post('https://api.openai.com/v1/responses', [
                    'model' => $model,
                    'input' => [
                        [
                            'role' => 'system',
                            'content' => 'Anda adalah AI growth strategist untuk landing page SaaS Indonesia. Evaluasi data traffic, cek praktik SEO/CRO terbaru yang relevan, nilai efektivitasnya, lalu pilih optimisasi otomatis yang paling mungkin meningkatkan kunjungan berkualitas dan pendaftaran. Jawab ringkas dalam Bahasa Indonesia dan jangan membuat klaim palsu.',
                        ],
                        [
                            'role' => 'user',
                            'content' => json_encode([
                                'app_name' => config('app.name', 'POS Dealer'),
                                'tenant_aktif' => $tenantCount,
                                'plans' => $plans->map(fn (SubscriptionPlan $plan) => [
                                    'id' => $plan->id,
                                    'name' => $plan->name,
                                    'price' => $plan->price,
                                    'discounted_price' => $plan->discounted_price,
                                ])->values()->all(),
                                'metrics_30_hari' => $metrics,
                                'traffic_signals' => $trafficSignals,
                                'constraints' => [
                                    'meta_title_max' => 70,
                                    'meta_description_max' => 170,
                                    'hero_cta_max' => 60,
                                    'audience' => 'pemilik bisnis servis HP/komputer, toko sparepart, dan jasa servis',
                                ],
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        ],
                    ],
                    'text' => [
                        'format' => [
                            'type' => 'json_schema',
                            'name' => 'landing_growth_seo_optimization',
                            'schema' => $schema,
                            'strict' => true,
                        ],
                    ],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $decoded = $this->extractResponseJson($response->json());

            if (! is_array($decoded)) {
                return null;
            }

            data_set($decoded, 'optimization_notes.ai_source', 'OpenAI ' . $model);

            return $decoded;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $trafficSignals
     * @return array<string, mixed>
     */
    protected function buildRuleBasedSeoOptimization(?SubscriptionPlan $bestPlan, int $tenantCount, array $trafficSignals): array
    {
        $primaryKeyword = 'aplikasi kasir servis hp';
        $keywords = collect([
            $primaryKeyword,
            'software manajemen servis',
            'aplikasi servis komputer',
            'pos multi tenant',
            'aplikasi toko sparepart',
            'laporan servis otomatis',
            $bestPlan ? 'paket ' . Str::lower($bestPlan->name) : null,
        ])->filter()->values()->all();
        $effectivenessScore = (int) min(92, 68 + ($tenantCount > 0 ? 8 : 0) + ($trafficSignals['has_conversion'] ? 10 : 0));

        return [
            'meta_title' => sprintf('%s - Aplikasi Kasir & Servis Siap Langganan', config('app.name', 'POS Dealer')),
            'meta_description' => sprintf(
                'Kelola servis, stok, kasir, pelanggan, dan laporan bisnis dalam satu sistem. %s tenant aktif membuktikan proses langganan cepat dan mudah.',
                number_format($tenantCount, 0, ',', '.')
            ),
            'keywords' => $keywords,
            'hero_badge' => $tenantCount > 0 ? sprintf('%s bisnis sudah percaya', number_format($tenantCount, 0, ',', '.')) : 'Sistem Manajemen Servis #1 di Indonesia',
            'hero_cta' => $bestPlan ? 'Mulai langganan paket ' . $bestPlan->name : 'Mulai Langganan Sekarang',
            'optimization_notes' => [
                'ai_source' => 'Rule-based fallback (OpenAI API belum aktif)',
                'effectiveness_score' => $effectivenessScore,
                'latest_check' => 'Mengecek sinyal traffic terbaru 30 hari: sumber utama ' . $trafficSignals['top_source'] . ', perangkat dominan ' . $trafficSignals['top_device'] . '.',
                'traffic_signal' => $trafficSignals['summary'],
                'recommendation' => 'Prioritaskan keyword niat-beli "aplikasi kasir servis hp", social proof tenant aktif, dan CTA langsung ke paket paling mudah dicoba.',
                'why_effective' => 'Kombinasi intent keyword, bukti kepercayaan, dan CTA spesifik biasanya lebih kuat untuk menarik pengunjung siap daftar dibanding copywriting umum.',
                'next_experiment' => 'Uji variasi CTA berbasis manfaat seperti "Coba Dashboard Servis" jika traffic naik tetapi konversi belum membaik.',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $optimization
     * @param  array<string, mixed>  $fallback
     * @return array<string, mixed>
     */
    protected function normalizeSeoOptimization(array $optimization, array $fallback): array
    {
        $notes = Arr::get($optimization, 'optimization_notes', []);

        return [
            'meta_title' => Str::limit((string) ($optimization['meta_title'] ?? $fallback['meta_title']), 70, ''),
            'meta_description' => Str::limit((string) ($optimization['meta_description'] ?? $fallback['meta_description']), 170, ''),
            'keywords' => collect($optimization['keywords'] ?? $fallback['keywords'])
                ->filter(fn ($keyword) => is_string($keyword) && trim($keyword) !== '')
                ->map(fn ($keyword) => Str::lower(trim($keyword)))
                ->unique()
                ->take(8)
                ->values()
                ->all(),
            'hero_badge' => Str::limit((string) ($optimization['hero_badge'] ?? $fallback['hero_badge']), 90, ''),
            'hero_cta' => Str::limit((string) ($optimization['hero_cta'] ?? $fallback['hero_cta']), 60, ''),
            'optimization_notes' => [
                'ai_source' => (string) ($notes['ai_source'] ?? Arr::get($fallback, 'optimization_notes.ai_source')),
                'effectiveness_score' => (int) max(0, min(100, (int) ($notes['effectiveness_score'] ?? Arr::get($fallback, 'optimization_notes.effectiveness_score', 70)))),
                'latest_check' => (string) ($notes['latest_check'] ?? Arr::get($fallback, 'optimization_notes.latest_check')),
                'traffic_signal' => (string) ($notes['traffic_signal'] ?? Arr::get($fallback, 'optimization_notes.traffic_signal')),
                'recommendation' => (string) ($notes['recommendation'] ?? Arr::get($fallback, 'optimization_notes.recommendation')),
                'why_effective' => (string) ($notes['why_effective'] ?? Arr::get($fallback, 'optimization_notes.why_effective')),
                'next_experiment' => (string) ($notes['next_experiment'] ?? Arr::get($fallback, 'optimization_notes.next_experiment')),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    protected function trafficSignals(array $metrics): array
    {
        $topSource = collect($metrics['sources'] ?? [])->sortByDesc('visits')->first();
        $topDevice = collect($metrics['devices'] ?? [])->sortByDesc('visits')->first();
        $conversionRate = (float) ($metrics['conversion_rate'] ?? 0);

        return [
            'top_source' => $topSource['source'] ?? 'direct',
            'top_device' => $topDevice['device'] ?? 'unknown',
            'has_conversion' => ((int) ($metrics['conversions'] ?? 0)) > 0,
            'summary' => sprintf(
                '%s visit, %s visitor unik, %s pendaftaran, rasio konversi %s%% dalam 30 hari.',
                number_format((int) ($metrics['total_visits'] ?? 0), 0, ',', '.'),
                number_format((int) ($metrics['unique_visitors'] ?? 0), 0, ',', '.'),
                number_format((int) ($metrics['conversions'] ?? 0), 0, ',', '.'),
                number_format($conversionRate, 2, ',', '.')
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>|null
     */
    protected function extractResponseJson(array $response): ?array
    {
        $text = collect($response['output'] ?? [])
            ->flatMap(fn ($item) => $item['content'] ?? [])
            ->firstWhere('type', 'output_text')['text'] ?? null;

        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        $decoded = json_decode($text, true);

        return is_array($decoded) ? $decoded : null;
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
                ->mapWithKeys(fn (int $days) => [$days => $this->serializeMetricsSummary($this->dashboardMetrics($days))])
                ->all(),
            'broadcasted_at' => now()->toIso8601String(),
        ];
    }

    public function metricsPayload(int $days): array
    {
        return $this->serializeMetrics($this->dashboardMetrics($days));
    }

    protected function serializeMetricsSummary(array $metrics): array
    {
        return [
            'days' => $metrics['days'],
            'total_visits' => $metrics['total_visits'],
            'unique_visitors' => $metrics['unique_visitors'],
            'conversions' => $metrics['conversions'],
            'conversion_rate' => $metrics['conversion_rate'],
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
