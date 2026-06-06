<?php

namespace App\Services\SalesAi;

use App\Tenancy\Models\LeadDiagnosis;
use App\Tenancy\Models\ProfessionalServiceLead;
use App\Tenancy\Models\SubscriptionPlan;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class AiBusinessDiagnosisService
{
    private const PROMPT_VERSION = 'sales-ai-v1';

    /**
     * @param  array<string, mixed>  $payload
     */
    public function diagnose(array $payload): LeadDiagnosis
    {
        $plans = SubscriptionPlan::query()
            ->where('show_on_landing', true)
            ->orderBy('price')
            ->get();

        $fallback = $this->buildRuleBasedDiagnosis($payload, $plans);
        $result = $this->buildOpenAiDiagnosis($payload, $plans) ?? $fallback;
        $result = $this->normalizeResult($result, $fallback, $plans);

        $lead = ProfessionalServiceLead::create([
            'name' => $payload['name'] ?? null,
            'business_name' => $payload['business_name'],
            'business_type' => $payload['business_type'],
            'phone' => $payload['phone'],
            'email' => $payload['email'] ?? null,
            'city' => $payload['city'] ?? null,
            'monthly_service_orders' => $payload['monthly_service_orders'] ?? null,
            'technician_count' => $payload['technician_count'] ?? null,
            'main_problem' => $payload['main_problem'] ?? null,
            'uses_paper_notes' => (bool) ($payload['uses_paper_notes'] ?? false),
            'has_stock_problem' => (bool) ($payload['has_stock_problem'] ?? false),
            'has_finance_report' => (bool) ($payload['has_finance_report'] ?? false),
            'source' => $payload['source'] ?? 'landing_ai_diagnosis',
            'status' => 'diagnosed',
            'recommended_plan_id' => $result['recommended_plan_id'] ?? null,
            'score' => $result['score'],
        ]);

        return LeadDiagnosis::create([
            'lead_id' => $lead->id,
            'input_payload' => $this->inputPayload($payload, $plans),
            'score' => $result['score'],
            'lead_temperature' => $result['lead_temperature'],
            'pain_points' => $result['pain_points'],
            'recommended_features' => $result['recommended_features'],
            'recommended_plan_id' => $result['recommended_plan_id'],
            'ai_summary' => $result['summary'],
            'reason' => $result['reason'],
            'cta_text' => $result['cta'],
            'whatsapp_followup' => $result['whatsapp_followup'],
            'provider' => $result['provider'],
            'model' => $result['model'] ?? null,
            'prompt_version' => self::PROMPT_VERSION,
            'output_payload' => $result,
        ])->load(['lead', 'recommendedPlan']);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Collection<int, SubscriptionPlan>  $plans
     * @return array<string, mixed>|null
     */
    private function buildOpenAiDiagnosis(array $payload, Collection $plans): ?array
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
                'score' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
                'lead_temperature' => ['type' => 'string', 'enum' => ['cold', 'warm', 'hot']],
                'pain_points' => ['type' => 'array', 'items' => ['type' => 'string'], 'minItems' => 2, 'maxItems' => 5],
                'recommended_features' => ['type' => 'array', 'items' => ['type' => 'string'], 'minItems' => 2, 'maxItems' => 5],
                'recommended_plan_id' => ['type' => ['integer', 'null']],
                'recommended_plan_name' => ['type' => ['string', 'null']],
                'summary' => ['type' => 'string'],
                'reason' => ['type' => 'string'],
                'cta' => ['type' => 'string'],
                'whatsapp_followup' => ['type' => 'string'],
            ],
            'required' => [
                'score',
                'lead_temperature',
                'pain_points',
                'recommended_features',
                'recommended_plan_id',
                'recommended_plan_name',
                'summary',
                'reason',
                'cta',
                'whatsapp_followup',
            ],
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
                            'content' => 'Anda adalah konsultan sales untuk aplikasi Profesional Servis. Buat diagnosis bisnis servis yang jujur, spesifik, tidak berlebihan, dan mendorong calon pelanggan memilih paket langganan yang paling cocok. Gunakan Bahasa Indonesia yang ramah.',
                        ],
                        [
                            'role' => 'user',
                            'content' => json_encode($this->inputPayload($payload, $plans), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        ],
                    ],
                    'text' => [
                        'format' => [
                            'type' => 'json_schema',
                            'name' => 'professional_service_business_diagnosis',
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

            $decoded['provider'] = 'openai';
            $decoded['model'] = $model;

            return $decoded;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Collection<int, SubscriptionPlan>  $plans
     * @return array<string, mixed>
     */
    private function buildRuleBasedDiagnosis(array $payload, Collection $plans): array
    {
        $orders = (int) ($payload['monthly_service_orders'] ?? 0);
        $technicians = (int) ($payload['technician_count'] ?? 0);
        $usesPaper = (bool) ($payload['uses_paper_notes'] ?? false);
        $stockProblem = (bool) ($payload['has_stock_problem'] ?? false);
        $hasFinanceReport = (bool) ($payload['has_finance_report'] ?? false);
        $mainProblem = (string) ($payload['main_problem_label'] ?? $payload['main_problem'] ?? 'operasional belum rapi');

        $score = 35;
        $score += min(25, (int) floor($orders / 8));
        $score += min(15, $technicians * 5);
        $score += $usesPaper ? 10 : 0;
        $score += $stockProblem ? 10 : 0;
        $score += ! $hasFinanceReport ? 8 : 0;
        $score = max(0, min(100, $score));

        $painPoints = [];
        if ($usesPaper) {
            $painPoints[] = 'Nota servis masih berisiko hilang atau sulit dilacak.';
        }
        if ($stockProblem) {
            $painPoints[] = 'Stok sparepart berpotensi selisih karena belum terpantau real-time.';
        }
        if (! $hasFinanceReport) {
            $painPoints[] = 'Laporan keuangan belum konsisten sehingga pemilik sulit membaca performa harian.';
        }
        if ($orders >= 80) {
            $painPoints[] = 'Volume servis sudah cukup ramai dan membutuhkan tracking status yang lebih rapi.';
        }
        if ($technicians >= 2) {
            $painPoints[] = 'Pembagian pekerjaan teknisi perlu dipantau agar progress servis lebih jelas.';
        }
        if ($painPoints === []) {
            $painPoints[] = 'Operasional bisnis sudah berjalan, tetapi data servis dan pelanggan tetap perlu dirapikan sejak awal.';
        }

        $features = collect([
            'Tracking status servis pelanggan',
            'Manajemen stok sparepart',
            'Laporan penjualan dan keuangan',
            'Riwayat pelanggan dan nota digital',
            'Dashboard kontrol untuk pemilik bisnis',
        ])->take($orders >= 80 || $stockProblem ? 5 : 4)->values()->all();

        $recommendedPlan = $this->choosePlan($plans, $score, $orders, $technicians, $stockProblem);
        $planName = $recommendedPlan?->name;
        $temperature = $score >= 70 ? 'hot' : ($score >= 45 ? 'warm' : 'cold');
        $businessName = (string) $payload['business_name'];

        return [
            'score' => $score,
            'lead_temperature' => $temperature,
            'pain_points' => array_values(array_slice($painPoints, 0, 5)),
            'recommended_features' => $features,
            'recommended_plan_id' => $recommendedPlan?->id,
            'recommended_plan_name' => $planName,
            'summary' => "{$businessName} sudah punya potensi untuk dikelola lebih rapi. Dari jawaban Anda, prioritas utamanya adalah {$mainProblem}, sehingga sistem pencatatan servis, stok, dan laporan akan membantu pemilik bisnis mengambil keputusan lebih cepat.",
            'reason' => $planName
                ? "Paket {$planName} paling sesuai dengan kondisi usaha Anda saat ini karena mempertimbangkan volume servis, jumlah teknisi, dan kebutuhan kontrol operasional."
                : 'Paket berlangganan dapat dipilih setelah paket aktif ditampilkan di landing page.',
            'cta' => $planName
                ? "Mulai rapikan operasional {$businessName} dengan Paket {$planName}."
                : "Mulai rapikan operasional {$businessName} bersama Profesional Servis.",
            'whatsapp_followup' => $this->buildWhatsappFollowup($payload, $score, $planName, $mainProblem),
            'provider' => 'rule_based',
            'model' => null,
        ];
    }

    /**
     * @param  Collection<int, SubscriptionPlan>  $plans
     */
    private function choosePlan(Collection $plans, int $score, int $orders, int $technicians, bool $stockProblem): ?SubscriptionPlan
    {
        if ($plans->isEmpty()) {
            return null;
        }

        if ($score >= 70 || $orders >= 120 || $technicians >= 3) {
            return $plans->values()->get(min(2, $plans->count() - 1));
        }

        if ($score >= 45 || $orders >= 50 || $technicians >= 2 || $stockProblem) {
            return $plans->values()->get(min(1, $plans->count() - 1));
        }

        return $plans->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function buildWhatsappFollowup(array $payload, int $score, ?string $planName, string $mainProblem): string
    {
        $name = filled($payload['name'] ?? null) ? (string) $payload['name'] : 'Kak';
        $businessName = (string) $payload['business_name'];
        $planText = $planName ? " Rekomendasi paket awal: {$planName}." : '';

        return "Halo {$name}, hasil cek singkat untuk {$businessName}: skor kesiapan digitalnya {$score}/100. Prioritas yang perlu dirapikan adalah {$mainProblem}. Profesional Servis bisa membantu tracking servis, stok, dan laporan agar operasional lebih mudah dikontrol.{$planText}";
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Collection<int, SubscriptionPlan>  $plans
     * @return array<string, mixed>
     */
    private function inputPayload(array $payload, Collection $plans): array
    {
        return [
            'lead' => Arr::only($payload, [
                'name',
                'business_name',
                'business_type',
                'city',
                'monthly_service_orders',
                'technician_count',
                'main_problem',
                'main_problem_label',
                'business_type_label',
                'uses_paper_notes',
                'has_stock_problem',
                'has_finance_report',
            ]),
            'plans' => $plans->map(fn (SubscriptionPlan $plan): array => [
                'id' => $plan->id,
                'name' => $plan->name,
                'price' => (float) $plan->discounted_price,
                'billing_cycle' => $plan->billing_cycle_label,
                'features' => $plan->feature_labels,
            ])->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>|null
     */
    private function extractResponseJson(array $response): ?array
    {
        $text = $response['output_text'] ?? null;

        if (! is_string($text)) {
            $content = collect($response['output'] ?? [])
                ->flatMap(fn ($item) => $item['content'] ?? [])
                ->first(fn ($content): bool => is_array($content) && isset($content['text']));

            $text = is_array($content) ? ($content['text'] ?? null) : null;
        }

        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        $decoded = json_decode($text, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $fallback
     * @param  Collection<int, SubscriptionPlan>  $plans
     * @return array<string, mixed>
     */
    private function normalizeResult(array $result, array $fallback, Collection $plans): array
    {
        $planIds = $plans->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $recommendedPlanId = isset($result['recommended_plan_id']) ? (int) $result['recommended_plan_id'] : null;

        if ($recommendedPlanId !== null && ! in_array($recommendedPlanId, $planIds, true)) {
            $recommendedPlanId = $fallback['recommended_plan_id'];
        }

        $score = max(0, min(100, (int) ($result['score'] ?? $fallback['score'])));
        $temperature = in_array($result['lead_temperature'] ?? null, ['cold', 'warm', 'hot'], true)
            ? $result['lead_temperature']
            : ($score >= 70 ? 'hot' : ($score >= 45 ? 'warm' : 'cold'));

        return [
            'score' => $score,
            'lead_temperature' => $temperature,
            'pain_points' => $this->cleanList($result['pain_points'] ?? $fallback['pain_points'], $fallback['pain_points']),
            'recommended_features' => $this->cleanList($result['recommended_features'] ?? $fallback['recommended_features'], $fallback['recommended_features']),
            'recommended_plan_id' => $recommendedPlanId,
            'recommended_plan_name' => $result['recommended_plan_name'] ?? $fallback['recommended_plan_name'],
            'summary' => $this->cleanText($result['summary'] ?? null, $fallback['summary'], 900),
            'reason' => $this->cleanText($result['reason'] ?? null, $fallback['reason'], 700),
            'cta' => $this->cleanText($result['cta'] ?? null, $fallback['cta'], 180),
            'whatsapp_followup' => $this->cleanText($result['whatsapp_followup'] ?? null, $fallback['whatsapp_followup'], 1000),
            'provider' => in_array($result['provider'] ?? null, ['openai', 'rule_based'], true) ? $result['provider'] : $fallback['provider'],
            'model' => $result['model'] ?? $fallback['model'],
        ];
    }

    /**
     * @param  mixed  $items
     * @param  array<int, string>  $fallback
     * @return array<int, string>
     */
    private function cleanList(mixed $items, array $fallback): array
    {
        if (! is_array($items)) {
            return $fallback;
        }

        $cleaned = collect($items)
            ->filter(fn ($item): bool => is_string($item) && trim($item) !== '')
            ->map(fn (string $item): string => Str::limit(trim($item), 180, ''))
            ->take(5)
            ->values()
            ->all();

        return $cleaned === [] ? $fallback : $cleaned;
    }

    private function cleanText(?string $value, string $fallback, int $limit): string
    {
        if (! is_string($value) || trim($value) === '') {
            return $fallback;
        }

        return Str::limit(trim($value), $limit, '');
    }
}
