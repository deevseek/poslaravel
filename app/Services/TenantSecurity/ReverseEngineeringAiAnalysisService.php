<?php

namespace App\Services\TenantSecurity;

use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantAuthLog;
use App\Tenancy\Models\TenantReverseEngineeringAnalysis;
use App\Tenancy\Models\TenantScreenshotLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ReverseEngineeringAiAnalysisService
{
    public function analyzeAll(int $days = 30): Collection
    {
        $from = CarbonImmutable::now()->subDays($days);
        $until = CarbonImmutable::now();

        return Tenant::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Tenant $tenant) => $this->analyzeTenant($tenant, $from, $until));
    }

    public function analyzeTenant(Tenant $tenant, CarbonImmutable $from, CarbonImmutable $until): TenantReverseEngineeringAnalysis
    {
        $screenshots = TenantScreenshotLog::query()
            ->where('tenant_id', $tenant->id)
            ->whereBetween('occurred_at', [$from, $until])
            ->get();

        $authLogs = TenantAuthLog::query()
            ->where('tenant_id', $tenant->id)
            ->whereBetween('occurred_at', [$from, $until])
            ->get();

        $signals = $this->buildSignals($screenshots, $authLogs);
        $score = $this->score($signals);
        $level = match (true) {
            $score >= 80 => 'critical',
            $score >= 60 => 'high',
            $score >= 35 => 'medium',
            default => 'low',
        };

        return TenantReverseEngineeringAnalysis::create([
            'tenant_id' => $tenant->id,
            'risk_score' => $score,
            'risk_level' => $level,
            'status' => $level === 'low' ? 'monitoring' : 'needs_review',
            'signals' => $signals,
            'ai_summary' => $this->summarize($tenant, $signals, $score, $level),
            'recommendations' => $this->recommendations($level),
            'analyzed_from' => $from,
            'analyzed_until' => $until,
        ]);
    }

    protected function buildSignals(Collection $screenshots, Collection $authLogs): array
    {
        $uniqueScreenshotUsers = $screenshots->pluck('user_email')->filter()->unique()->count();
        $uniqueIps = $authLogs->pluck('ip_address')->merge($screenshots->pluck('ip_address'))->filter()->unique()->count();
        $afterHoursScreenshots = $screenshots->filter(fn ($log) => in_array((int) $log->occurred_at?->format('H'), range(0, 5), true))->count();
        $screenshotBursts = $screenshots->groupBy(fn ($log) => $log->occurred_at?->format('Y-m-d H'))->filter(fn ($items) => $items->count() >= 5)->count();
        $sensitivePages = $screenshots->filter(function ($log) {
            $page = strtolower((string) ($log->route_name ?: $log->page_url));

            return str_contains($page, 'settings')
                || str_contains($page, 'users')
                || str_contains($page, 'roles')
                || str_contains($page, 'products')
                || str_contains($page, 'pos');
        })->count();

        return [
            'screenshot_count' => $screenshots->count(),
            'unique_screenshot_users' => $uniqueScreenshotUsers,
            'unique_ip_count' => $uniqueIps,
            'after_hours_screenshot_count' => $afterHoursScreenshots,
            'screenshot_burst_hours' => $screenshotBursts,
            'sensitive_page_screenshot_count' => $sensitivePages,
            'login_count' => $authLogs->where('event', 'login')->count(),
            'logout_count' => $authLogs->where('event', 'logout')->count(),
        ];
    }

    protected function score(array $signals): int
    {
        $score = 0;
        $score += min(35, $signals['screenshot_count'] * 4);
        $score += min(15, $signals['unique_screenshot_users'] * 5);
        $score += min(15, $signals['sensitive_page_screenshot_count'] * 3);
        $score += min(15, $signals['screenshot_burst_hours'] * 8);
        $score += min(10, $signals['after_hours_screenshot_count'] * 2);
        $score += min(10, max(0, $signals['unique_ip_count'] - 2) * 2);

        return min(100, $score);
    }

    protected function summarize(Tenant $tenant, array $signals, int $score, string $level): string
    {
        if ($score < 35) {
            return "AI internal menilai tenant {$tenant->name} masih berisiko rendah. Tidak ada pola kuat yang membuktikan reverse engineering; lanjutkan monitoring rutin.";
        }

        return "AI internal menandai tenant {$tenant->name} sebagai {$level} risk berdasarkan {$signals['screenshot_count']} deteksi screenshot, {$signals['sensitive_page_screenshot_count']} pada halaman sensitif, dan {$signals['screenshot_burst_hours']} jam dengan burst aktivitas. Hasil ini adalah indikasi awal, bukan bukti final; perlu review manual sebelum tindakan sanksi.";
    }

    protected function recommendations(string $level): array
    {
        return match ($level) {
            'critical', 'high' => [
                'Hubungi pemilik tenant untuk klarifikasi aktivitas dokumentasi aplikasi.',
                'Audit akun user dan IP yang paling sering memicu screenshot.',
                'Pertimbangkan watermark tenant pada halaman sensitif dan pembatasan akses sementara.',
            ],
            'medium' => [
                'Pantau 7 hari berikutnya dan cek ulang jika frekuensi screenshot meningkat.',
                'Review halaman yang paling sering didokumentasikan oleh tenant.',
            ],
            default => [
                'Lanjutkan monitoring otomatis.',
            ],
        };
    }
}
