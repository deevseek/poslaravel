<?php

namespace App\Http\Controllers;

use App\Services\SalesAi\AiBusinessDiagnosisService;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalesAiDiagnosisController extends Controller
{
    public function store(Request $request, TenantManager $tenantManager, AiBusinessDiagnosisService $diagnosisService): JsonResponse|RedirectResponse
    {
        if (! $tenantManager->isCentralHost($request->getHost())) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'business_name' => ['required', 'string', 'max:255'],
            'business_type' => ['required', 'string', Rule::in(['servis_hp', 'servis_laptop', 'servis_elektronik', 'toko_sparepart', 'retail_servis'])],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'monthly_service_orders' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'technician_count' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'main_problem' => ['required', 'string', Rule::in(['nota_hilang', 'status_servis', 'stok_selisih', 'laporan_manual', 'pelanggan_sulit_difollowup', 'operasional_belum_rapi'])],
            'uses_paper_notes' => ['nullable', 'boolean'],
            'has_stock_problem' => ['nullable', 'boolean'],
            'has_finance_report' => ['nullable', 'boolean'],
            'source' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['uses_paper_notes'] = $request->boolean('uses_paper_notes');
        $validated['has_stock_problem'] = $request->boolean('has_stock_problem');
        $validated['has_finance_report'] = $request->boolean('has_finance_report');
        $validated['main_problem_label'] = $this->mainProblemLabels()[$validated['main_problem']] ?? $validated['main_problem'];
        $validated['business_type_label'] = $this->businessTypeLabels()[$validated['business_type']] ?? $validated['business_type'];

        $diagnosis = $diagnosisService->diagnose($validated);

        if (! $request->expectsJson()) {
            return back()->with('sales_ai_diagnosis_id', $diagnosis->id);
        }

        return response()->json([
            'message' => 'Diagnosis berhasil dibuat.',
            'data' => [
                'lead_id' => $diagnosis->lead_id,
                'score' => $diagnosis->score,
                'lead_temperature' => $diagnosis->lead_temperature,
                'pain_points' => $diagnosis->pain_points,
                'recommended_features' => $diagnosis->recommended_features,
                'recommended_plan_id' => $diagnosis->recommended_plan_id,
                'recommended_plan_name' => $diagnosis->recommendedPlan?->name,
                'summary' => $diagnosis->ai_summary,
                'reason' => $diagnosis->reason,
                'cta' => $diagnosis->cta_text,
                'whatsapp_followup' => $diagnosis->whatsapp_followup,
                'provider' => $diagnosis->provider,
            ],
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function businessTypeLabels(): array
    {
        return [
            'servis_hp' => 'Servis HP',
            'servis_laptop' => 'Servis Laptop',
            'servis_elektronik' => 'Servis Elektronik',
            'toko_sparepart' => 'Toko Sparepart',
            'retail_servis' => 'Retail + Servis',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function mainProblemLabels(): array
    {
        return [
            'nota_hilang' => 'nota servis sering hilang atau sulit dicari',
            'status_servis' => 'pelanggan sering menanyakan status servis',
            'stok_selisih' => 'stok sparepart sering selisih',
            'laporan_manual' => 'laporan masih dibuat manual',
            'pelanggan_sulit_difollowup' => 'pelanggan sulit difollow-up',
            'operasional_belum_rapi' => 'operasional bisnis belum rapi',
        ];
    }
}
