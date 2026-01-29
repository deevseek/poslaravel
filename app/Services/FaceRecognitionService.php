<?php

namespace App\Services;

use App\Exceptions\FaceApiBadResponseException;
use App\Exceptions\FaceApiUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FaceRecognitionService
{
    private string $baseUrl;
    private string $healthUrl;
    private int $timeout;
    private ?string $lastHealthError = null;

    public function __construct()
    {
        $this->baseUrl   = rtrim((string) config('attendance.face_api_url'), '/');
        $this->healthUrl = (string) config('attendance.face_api_health_url');
        $this->timeout   = (int) config('attendance.timeout', 20);
    }

    /* =====================================================
     | HEALTH CHECK
     ===================================================== */
    public function health(): bool
    {
        $this->lastHealthError = null;

        try {
            $response = Http::timeout($this->timeout)->get($this->healthUrl);
        } catch (ConnectionException $e) {
            $this->lastHealthError = 'connection_failed';
            Log::warning('Face API health connection failed', [
                'url' => $this->healthUrl,
                'exception' => $e->getMessage(),
            ]);
            return false;
        }

        if (! $response->ok()) {
            $this->lastHealthError = 'bad_response';
            Log::warning('Face API health bad response', [
                'url' => $this->healthUrl,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return false;
        }

        return true;
    }

    public function lastHealthError(): ?string
    {
        return $this->lastHealthError;
    }

    /* =====================================================
     | REGISTER FACE (BASE64)
     ===================================================== */
    public function registerFace(string $base64Image, int|string $employeeId): array
    {
        $response = $this->postJson(
            '/register-face-base64',
            [
                'image' => $base64Image,
                'employee_id'  => (string) $employeeId,
            ],
            true
        );

        return $this->normalizePayload($response);
    }

    /* =====================================================
     | VERIFY FACE (BASE64) — ABSENSI
     ===================================================== */
    public function verifyFace(string $base64Image, ?string $employeeId = null): array
    {
        $payload = [
            'image' => $base64Image,
            'employee_id' => $employeeId !== null ? (string) $employeeId : null,
        ];

        $payload = array_filter($payload, static fn ($value) => $value !== null);

        $response = $this->postJson('/verify-face-base64', $payload, true);

        return $this->normalizePayload($response);
    }

    /* =====================================================
     | IDENTIFY FACE (OPTIONAL, BASE64)
     ===================================================== */
    public function identifyFace(string $base64Image): array
    {
        $response = $this->postJson(
            '/identify-face-base64',
            [
                'image' => $base64Image,
            ],
            true
        );

        return $this->normalizePayload($response);
    }

    /* =====================================================
     | CORE HTTP JSON POST
     ===================================================== */
    private function postJson(string $path, array $payload, bool $allowErrorPayload = false): array
    {
        $url = $this->baseUrl . $path;

        try {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->asJson()
                ->post($url, $payload);
        } catch (ConnectionException $e) {
            Log::warning('Face API connection failed', [
                'url' => $url,
                'exception' => $e->getMessage(),
            ]);

            throw new FaceApiUnavailableException('Face API unavailable', $e);
        }

        $json = $response->json();

        if (! $response->ok()) {
            Log::warning('Face API bad response', [
                'url' => $url,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            if ($allowErrorPayload && is_array($json)) {
                return $json;
            }

            throw new FaceApiBadResponseException(
                'Face API returned bad response',
                $response->status(),
                $response->body()
            );
        }

        if (! is_array($json)) {
            throw new FaceApiBadResponseException(
                'Face API returned invalid JSON',
                $response->status(),
                $response->body()
            );
        }

        return $json;
    }

    /* =====================================================
     | NORMALIZE RESPONSE
     ===================================================== */
    private function normalizePayload(array $payload): array
    {
        $out = $payload;

        if (! array_key_exists('matched', $out)) {
            $out['matched'] =
                $out['is_match']
                ?? $out['verified']
                ?? $out['match']
                ?? null;
        }

        if (! array_key_exists('confidence', $out)) {
            $out['confidence'] =
                $out['confidence_score']
                ?? $out['similarity']
                ?? $out['score']
                ?? null;
        }

        if (! array_key_exists('user_id', $out)) {
            $out['user_id'] =
                $out['employee_id']
                ?? $out['id']
                ?? null;
        }

        if (! array_key_exists('faces_detected', $out)) {
            $out['faces_detected'] =
                $out['face_count']
                ?? null;
        }

        return $out;
    }
}
