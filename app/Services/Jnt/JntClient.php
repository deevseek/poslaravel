<?php

namespace App\Services\Jnt;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class JntClient
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function isEnabled(): bool { return filter_var($this->setting(Setting::JNT_ENABLED, env('JNT_ENABLED', false)), FILTER_VALIDATE_BOOLEAN); }
    public function sign(string $json): string { return base64_encode(md5($json.$this->setting(Setting::JNT_SIGNATURE_KEY, env('JNT_SIGNATURE_KEY', '')))); }

    public function rate(array $payload): array
    {
        $endpoint = $this->endpoint(Setting::JNT_TARIFF_ENDPOINT, 'JNT_TARIFF_ENDPOINT');
        $json = json_encode($payload, self::JSON_FLAGS);
        $response = $this->postForm($endpoint, ['data' => $json, 'sign' => $this->sign($json)]);
        if (($response['is_success'] ?? null) !== 'true' && ($response['is_success'] ?? null) !== true) {
            throw new RuntimeException($response['message'] ?? 'Gagal cek ongkir J&T.');
        }
        $content = $response['content'] ?? '[]';
        $services = is_string($content) ? json_decode($content, true) : $content;
        return ['services' => is_array($services) ? $services : [], 'raw' => $response];
    }

    public function createOrder(array $payload): array
    {
        $endpoint = $this->endpoint(Setting::JNT_ORDER_ENDPOINT, 'JNT_ORDER_ENDPOINT');
        $json = json_encode(['detail' => [$payload]], self::JSON_FLAGS);
        $response = $this->postForm($endpoint, ['data_param' => $json, 'data_sign' => $this->sign($json)]);
        $detail = $response['detail'][0] ?? [];
        $status = strtolower((string) ($detail['status'] ?? ''));
        if (! in_array($status, ['sukses', 'success'], true)) {
            throw new RuntimeException($detail['reason'] ?? $detail['msg'] ?? $detail['status'] ?? $response['desc'] ?? 'Billing J&T gagal.');
        }
        return $response;
    }

    public function track(string $awbNo): array
    {
        $endpoint = $this->endpoint(Setting::JNT_TRACK_ENDPOINT, 'JNT_TRACK_ENDPOINT');
        $json = json_encode(['awb' => $awbNo, 'eccompanyid' => $this->setting(Setting::JNT_ECCOMPANY_ID, env('JNT_ECCOMPANY_ID', ''))], self::JSON_FLAGS);
        return Http::withBasicAuth((string) $this->setting(Setting::JNT_TRACK_BASIC_USERNAME, env('JNT_TRACK_BASIC_USERNAME', '')), (string) $this->setting(Setting::JNT_TRACK_BASIC_PASSWORD, env('JNT_TRACK_BASIC_PASSWORD', '')))
            ->timeout(20)->retry(2, 500)->withBody($json, 'text/plain')->post($endpoint)->throw()->json() ?? [];
    }

    public function cancel(string $orderId, string $remark = 'Canceled by POS'): array
    {
        $payload = ['username' => $this->setting(Setting::JNT_USERNAME, env('JNT_USERNAME', '')), 'api_key' => $this->setting(Setting::JNT_API_KEY, env('JNT_API_KEY', '')), 'orderid' => $orderId, 'remark' => $remark];
        $json = json_encode($payload, self::JSON_FLAGS);
        return $this->postForm($this->endpoint(Setting::JNT_CANCEL_ENDPOINT, 'JNT_CANCEL_ENDPOINT'), ['data_param' => $json, 'data_sign' => $this->sign($json)]);
    }

    public function postForm(string $endpoint, array $form): array
    {
        if (! $this->isEnabled()) throw new RuntimeException('Integrasi J&T belum aktif.');
        if (blank($endpoint)) throw new RuntimeException('Endpoint J&T belum diisi.');
        try { return Http::asForm()->timeout(20)->retry(2, 500)->post($endpoint, $form)->throw()->json() ?? []; }
        catch (\Throwable $e) { Log::warning('J&T request failed', ['endpoint' => $endpoint, 'error' => $e->getMessage()]); throw $e; }
    }

    public function sanitizeText(string $value, int $maxLength): string { return mb_substr(trim(preg_replace('/[^\pL\pN\s.,\-\/]/u', ' ', $value) ?? ''), 0, $maxLength); }
    private function endpoint(string $key, string $env): string { return (string) $this->setting($key, env($env, '')); }
    public function setting(string $key, mixed $default = null): mixed { return Setting::getValue($key, $default); }
}
