<?php

namespace App\Http\Controllers;

use App\Tenancy\Models\LandingPageSeoSetting;
use App\Tenancy\Models\LandingPageVisit;
use App\Tenancy\Services\LandingGrowthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingGrowthController extends Controller
{
    public function index(Request $request, LandingGrowthService $growthService): View
    {
        $days = max(7, min(90, (int) $request->integer('days', 30)));
        $metrics = $growthService->dashboardMetrics($days);
        $seoSetting = $growthService->activeSeoSetting();
        $recentVisits = LandingPageVisit::query()
            ->with(['plan:id,name', 'registration:id,name,email,status'])
            ->latest()
            ->paginate(15)
            ->appends(['days' => $days]);

        return view('tenants.growth.index', compact('metrics', 'seoSetting', 'recentVisits', 'days'));
    }

    public function metrics(Request $request, LandingGrowthService $growthService): JsonResponse
    {
        $days = max(7, min(90, $request->integer('days', 30)));

        return response()->json($growthService->metricsPayload($days));
    }

    public function updateSeo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'meta_title' => ['required', 'string', 'max:70'],
            'meta_description' => ['required', 'string', 'max:170'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'canonical_url' => ['nullable', 'url', 'max:255'],
            'og_image' => ['nullable', 'url', 'max:255'],
            'hero_badge' => ['nullable', 'string', 'max:90'],
            'hero_cta' => ['nullable', 'string', 'max:60'],
        ]);

        LandingPageSeoSetting::query()->update(['is_active' => false]);
        LandingPageSeoSetting::create([
            ...$validated,
            'keywords' => collect(explode(',', (string) ($validated['keywords'] ?? '')))
                ->map(fn ($keyword) => trim($keyword))
                ->filter()
                ->values()
                ->all(),
            'structured_data' => null,
            'optimization_notes' => ['manual' => 'Pengaturan SEO diperbarui manual dari dashboard central.'],
            'last_optimized_at' => now(),
            'is_active' => true,
        ]);

        return redirect()
            ->route('landing-growth.index')
            ->with('success', 'SEO landing page berhasil diperbarui dan langsung aktif.');
    }

    public function optimize(LandingGrowthService $growthService): RedirectResponse
    {
        $seoSetting = $growthService->autoOptimizeSeo();

        return redirect()
            ->route('landing-growth.index')
            ->with('success', 'SEO otomatis berbasis AI berhasil dibuat ulang dari traffic terbaru, skor efektivitas, dan rekomendasi optimisasi paling relevan.')
            ->with('optimized_seo_form', [
                'meta_title' => $seoSetting->meta_title,
                'meta_description' => $seoSetting->meta_description,
                'keywords' => collect($seoSetting->keywords)->implode(', '),
                'hero_badge' => $seoSetting->hero_badge,
                'hero_cta' => $seoSetting->hero_cta,
                'canonical_url' => $seoSetting->canonical_url,
                'og_image' => $seoSetting->og_image,
            ]);
    }
}
