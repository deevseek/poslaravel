<?php

namespace App\Services\Jnt;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class JntClient
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function isEnabled(): bool { return filter_var($this->platformSetting(Setting::JNT_ENABLED, env('JNT_ENABLED', false)), FILTER_VALIDATE_BOOLEAN); }
    public function signWithKey(string $json, string $key): string { return base64_encode(md5($json.$key)); }

    public function orderKey(): string
    {
        return $this->firstFilled([Setting::JNT_ORDER_KEY, 'JNT_ORDER_KEY', Setting::JNT_SIGNATURE_KEY, 'JNT_SIGNATURE_KEY']);
    }

    public function tariffKey(): string
    {
        return $this->firstFilled([Setting::JNT_TARIFF_KEY, 'JNT_TARIFF_KEY', Setting::JNT_SIGNATURE_KEY, 'JNT_SIGNATURE_KEY']);
    }

    public function cancelKey(): string
    {
        return $this->firstFilled([Setting::JNT_CANCEL_KEY, 'JNT_CANCEL_KEY', Setting::JNT_ORDER_KEY, 'JNT_ORDER_KEY', Setting::JNT_SIGNATURE_KEY, 'JNT_SIGNATURE_KEY']);
    }

    public function rate(array $payload): array
    {
        $endpoint = $this->endpoint(Setting::JNT_TARIFF_ENDPOINT, 'JNT_TARIFF_ENDPOINT');
        $key = $this->tariffKey();
        if (blank($key)) throw new RuntimeException('Tariff key J&T belum diisi.');
        $json = json_encode($payload, self::JSON_FLAGS);
        $response = $this->postForm($endpoint, ['data' => $json, 'sign' => $this->signWithKey($json, $key)]);
        if (($response['is_success'] ?? null) !== 'true' && ($response['is_success'] ?? null) !== true) {
            Log::debug('J&T tariff request failed', [
                'endpoint' => $endpoint,
                'cusName' => $payload['cusName'] ?? null,
                'sendSiteCode' => $payload['sendSiteCode'] ?? null,
                'destAreaCode' => $payload['destAreaCode'] ?? null,
                'productType' => $payload['productType'] ?? null,
                'weight' => $payload['weight'] ?? null,
                'message' => $response['message'] ?? $response['desc'] ?? null,
            ]);
            throw new RuntimeException($this->rateErrorMessage($response, $payload, $endpoint));
        }
        $content = $response['content'] ?? '[]';
        $services = is_string($content) ? json_decode($content, true) : $content;
        return ['services' => is_array($services) ? $services : [], 'raw' => $response, 'request' => $payload];
    }

    public function createOrder(array $payload): array
    {
        $endpoint = $this->endpoint(Setting::JNT_ORDER_ENDPOINT, 'JNT_ORDER_ENDPOINT');
        $key = $this->orderKey();
        if (blank($key)) throw new RuntimeException('Order key J&T belum diisi.');
        $json = json_encode(['detail' => [$payload]], self::JSON_FLAGS);
        Log::info('J&T create order request', [
            'endpoint' => $endpoint,
            'orderid' => $payload['orderid'] ?? null,
            'username' => $payload['username'] ?? null,
            'origin_code' => $payload['origin_code'] ?? null,
            'destination_code' => $payload['destination_code'] ?? null,
            'receiver_area' => $payload['receiver_area'] ?? null,
            'weight' => $payload['weight'] ?? null,
        ]);

        $response = $this->postForm($endpoint, ['data_param' => $json, 'data_sign' => $this->signWithKey($json, $key)]);
        $detail = $response['detail'][0] ?? [];
        $status = strtolower((string) ($detail['status'] ?? ''));
        if (! in_array($status, ['sukses', 'success'], true)) {
            $reason = $detail['reason'] ?? $detail['msg'] ?? $detail['status'] ?? $response['desc'] ?? 'Billing J&T gagal.';
            $errorType = $this->classifyOrderError((string) $reason);
            Log::warning('J&T create order failed', [
                'endpoint' => $endpoint,
                'orderid' => $payload['orderid'] ?? null,
                'reason' => $reason,
                'error_type' => $errorType,
            ]);
            throw new RuntimeException($reason);
        }
        return $response;
    }

    public function track(string $awbNo): array
    {
        $endpoint = $this->endpoint(Setting::JNT_TRACK_ENDPOINT, 'JNT_TRACK_ENDPOINT');
        if (! $this->isEnabled()) throw new RuntimeException('Integrasi J&T belum aktif.');
        if (blank($endpoint)) throw new RuntimeException('Endpoint J&T belum diisi.');
        $trackingUsername = $this->trackingUsername();
        $json = json_encode(['awb' => $awbNo, 'eccompanyid' => $this->platformSetting(Setting::JNT_ECCOMPANY_ID, env('JNT_ECCOMPANY_ID')) ?: $trackingUsername], self::JSON_FLAGS);
        $response = Http::withBasicAuth($trackingUsername, (string) $this->platformSetting(Setting::JNT_TRACK_BASIC_PASSWORD, env('JNT_TRACK_BASIC_PASSWORD', '')))
            ->timeout(20)->retry(2, 500)->withBody($json, 'text/plain')->post($endpoint)->throw()->json() ?? [];
        $error = strtolower((string) ($response['error_message'] ?? $response['message'] ?? ''));
        if (str_contains($error, 'authorization failed')) {
            throw new RuntimeException('Tracking J&T gagal: credential tracking belum authorized oleh server J&T.');
        }
        return $response;
    }

    public function cancel(string $orderId, string $remark = 'Canceled by POS'): array
    {
        $key = $this->cancelKey();
        if (blank($key)) throw new RuntimeException('Cancellation key J&T belum diisi.');
        $payload = ['username' => $this->platformSetting(Setting::JNT_USERNAME, env('JNT_USERNAME', '')), 'api_key' => $this->platformSetting(Setting::JNT_API_KEY, env('JNT_API_KEY', '')), 'orderid' => $orderId, 'remark' => $remark];
        $json = json_encode(['detail' => [$payload]], self::JSON_FLAGS);
        $response = $this->postForm($this->endpoint(Setting::JNT_CANCEL_ENDPOINT, 'JNT_CANCEL_ENDPOINT'), ['data_param' => $json, 'data_sign' => $this->signWithKey($json, $key)]);
        $detail = $response['detail'][0] ?? [];
        $status = strtolower((string) ($detail['status'] ?? $response['status'] ?? ''));
        if (! in_array($status, ['sukses', 'success'], true)) {
            throw new RuntimeException($detail['reason'] ?? $detail['msg'] ?? $response['message'] ?? $response['desc'] ?? 'Cancel J&T gagal.');
        }
        return $response;
    }

    public function postForm(string $endpoint, array $form): array
    {
        if (! $this->isEnabled()) throw new RuntimeException('Integrasi J&T belum aktif.');
        if (blank($endpoint)) throw new RuntimeException('Endpoint J&T belum diisi.');
        try { return Http::acceptJson()->asForm()->timeout(20)->retry(2, 500)->post($endpoint, $form)->throw()->json() ?? []; }
        catch (\Throwable $e) { Log::warning('J&T request failed', ['endpoint' => $endpoint, 'error' => $e->getMessage()]); throw $e; }
    }

    public function sanitizeText(string $value, int $maxLength): string { return mb_substr(trim(preg_replace('/[^\pL\pN\s.,\-\/]/u', ' ', $value) ?? ''), 0, $maxLength); }
    private function trackingUsername(): string { return (string) ($this->platformSetting(Setting::JNT_TRACK_BASIC_USERNAME, env('JNT_TRACK_BASIC_USERNAME')) ?: $this->platformSetting(Setting::JNT_USERNAME, env('JNT_USERNAME', ''))); }
    private function endpoint(string $key, string $env): string { return (string) $this->platformSetting($key, env($env, '')); }

    private function rateErrorMessage(array $response, array $payload, string $endpoint): string
    {
        $message = (string) ($response['message'] ?? 'Gagal cek ongkir J&T.');

        if (strtolower($message) !== 'invalid authorization') {
            return $message;
        }

        return 'Cek ongkir J&T gagal: credential ditolak oleh server J&T. Request sudah dikirim sesuai format dokumentasi. Periksa aktivasi akun J&T, endpoint, key, cusName, dan mapping area dari dashboard J&T.';
    }

    public function classifyOrderError(string $message): string
    {
        return match (true) {
            str_contains($message, 'Username atau Api Key salah') => 'credential_error',
            str_contains($message, 'Kesalahan signature') => 'signature_error',
            str_contains($message, 'Origin_code salah'), str_contains($message, 'Destination_code salah'), str_contains($message, 'Kecamatan Penerima Error') => 'mapping_error',
            str_contains($message, 'Orderid tidak boleh sama') => 'duplicate_order_error',
            default => 'provider_error',
        };
    }

    private function firstFilled(array $sources): string
    {
        foreach ($sources as $source) {
            $value = str_starts_with($source, 'JNT_') ? env($source) : $this->platformSetting($source);
            if (filled($value)) {
                return (string) $value;
            }
        }

        return '';
    }

    public function platformSetting(string $key, mixed $default = null): mixed
    {
        $envValue = env(strtoupper($key));
        return filled($envValue) ? $envValue : $this->centralSetting($key, $default);
    }

    public function tenantSetting(string $key, mixed $default = null): mixed
    {
        return Setting::getValue($key, $default);
    }

    /** @deprecated Use platformSetting() or tenantSetting() explicitly. */
    public function setting(string $key, mixed $default = null): mixed
    {
        return str_starts_with($key, 'jnt_') ? $this->platformSetting($key, $default) : $this->tenantSetting($key, $default);
    }

    private function centralSetting(string $key, mixed $default = null): mixed
    {
        try {
            $connection = config('tenancy.central_connection', config('database.default'));
            $value = DB::connection($connection)->table('settings')->where('key', $key)->value('value');

            return filled($value) ? $value : $default;
        } catch (\Throwable) {
            return $default;
        }
    }
}
