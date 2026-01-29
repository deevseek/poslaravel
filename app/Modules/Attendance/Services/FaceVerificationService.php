<?php

namespace App\Modules\Attendance\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FaceVerificationService
{
    private string $baseUrl;
    private string $verifyPath;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('attendance.face_api_url'), '/');
        $this->verifyPath = (string) config('attendance.face_api_verify_path', '/verify-face-base64');
        $this->timeout = (int) config('attendance.timeout');
    }

    public function verify(string $image, int|string|null $userId = null): FaceVerificationResult
    {
        $url = $this->buildVerifyUrl();
        $payload = array_filter([
            'image' => $image,
            'user_id' => $userId !== null ? (string) $userId : null,
            'employee_id' => $userId !== null ? (string) $userId : null,
        ], static fn ($value) => $value !== null);

        try {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->post($url, $payload);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Face API connection failed.', 0, $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Face API returned an error.', $response->status());
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RuntimeException('Face API returned an invalid response.');
        }

        $normalized = $this->normalizeResponse($payload);

        return new FaceVerificationResult(
            $normalized['matched'],
            $normalized['confidence'],
            $normalized['error'],
            $normalized['detail'],
            $normalized['faces_detected'],
        );
    }

    private function buildVerifyUrl(): string
    {
        $path = $this->verifyPath;

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $baseUrl = $this->baseUrl;

        foreach (['/verify-face', '/verify-face-base64', '/identify-face', '/register-face'] as $endpoint) {
            if (str_ends_with($baseUrl, $endpoint)) {
                $baseUrl = substr($baseUrl, 0, -strlen($endpoint));
                break;
            }
        }

        return $baseUrl . '/' . ltrim($path, '/');
    }

    private function normalizeResponse(array $payload): array
    {
        $data = $payload;
        if (isset($payload['data']) && is_array($payload['data'])) {
            $data = $payload['data'];
        }

        $matched = $data['matched']
            ?? $data['is_match']
            ?? $data['verified']
            ?? $data['match']
            ?? null;
        $confidence = $data['confidence']
            ?? $data['score']
            ?? $data['similarity']
            ?? $data['probability']
            ?? null;
        $facesDetected = $data['faces_detected']
            ?? $data['facesDetected']
            ?? $data['face_count']
            ?? null;
        $error = $data['error'] ?? null;
        $detail = $data['detail'] ?? null;

        if ($matched === null || $confidence === null) {
            throw new RuntimeException('Face API returned an invalid response.');
        }

        return [
            'matched' => (bool) $matched,
            'confidence' => (float) $confidence,
            'faces_detected' => $facesDetected !== null ? (int) $facesDetected : null,
            'error' => is_string($error) ? $error : null,
            'detail' => is_string($detail) ? $detail : null,
        ];
    }
}
