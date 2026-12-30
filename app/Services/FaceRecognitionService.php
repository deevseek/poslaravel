<?php

namespace App\Services;

use App\Exceptions\FaceApiBadResponseException;
use App\Exceptions\FaceApiUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FaceRecognitionService
{
    private string $baseUrl;
    private array $baseUrls;
    private string $healthPath;
    private ?string $healthUrlOverride;
    private string $registerPath;
    private string $verifyPath;
    private string $identifyPath;
    private int $timeout;
    private int $cooldownSeconds;
    private ?string $lastHealthError = null;
    private string $cooldownCacheKey;

    public function __construct()
    {
        $this->registerPath = (string) config('attendance.face_api_register_path', '/register-face');
        $this->verifyPath = (string) config('attendance.face_api_verify_path', '/verify-face-base64');
        $this->identifyPath = (string) config('attendance.face_api_identify_path', '/identify-face-base64');
        $rawBaseUrl = rtrim((string) config('attendance.face_api_url'), '/');
        $this->baseUrls = $this->normalizeBaseUrls(
            (array) config('attendance.face_api_urls', [$rawBaseUrl]),
            [
                $this->registerPath,
                $this->verifyPath,
                $this->identifyPath,
            ]
        );
        $this->baseUrl = $this->baseUrls[0] ?? $rawBaseUrl;
        $this->healthUrlOverride = (string) config('attendance.face_api_health_url');
        $this->healthPath = (string) config('attendance.face_api_health_path', '/health');
        $this->baseUrl = $this->normalizeBaseUrl($this->baseUrl, [
            $this->registerPath,
            $this->verifyPath,
            $this->identifyPath,
        ]);
        $this->timeout   = (int) config('attendance.timeout', 20);
        $this->cooldownSeconds = (int) config('attendance.cooldown_seconds', 0);
        $this->cooldownCacheKey = $this->buildCooldownCacheKey($this->baseUrl);
    }

    /* =====================================================
     | HEALTH CHECK
     ===================================================== */
    public function health(): bool
    {
        $this->lastHealthError = null;

        if ($this->isInCooldown()) {
            $this->lastHealthError = 'cooldown';
            return false;
        }

        $url = $this->resolveHealthUrl($this->baseUrl);
        $requestUrl = $url;

        try {
            $response = Http::timeout($this->timeout)->get($url);
        } catch (ConnectionException $e) {
            $alternateResponse = $this->attemptHealthWithAlternateBaseUrls();
            if ($alternateResponse) {
                $response = $alternateResponse['response'];
                $requestUrl = $alternateResponse['url'];
            } else {
                $fallbackUrl = $this->fallbackToHttp($url);
                if ($fallbackUrl !== null) {
                    try {
                        $response = Http::timeout($this->timeout)->get($fallbackUrl);
                        $this->applyHttpFallback($fallbackUrl);
                        $requestUrl = $fallbackUrl;
                    } catch (ConnectionException $fallbackException) {
                        $this->lastHealthError = 'connection_failed';
                        $this->logConnectionFailure('Face API health connection failed', $url, $e);
                        return false;
                    }
                } else {
                    $this->lastHealthError = 'connection_failed';
                    $this->logConnectionFailure('Face API health connection failed', $url, $e);
                    return false;
                }
            }
        }

        if (! $response->ok()) {
            $this->lastHealthError = 'bad_response';
            Log::warning('Face API health bad response', [
                'url' => $requestUrl,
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

    public function statusSummary(): array
    {
        $healthy = $this->health();

        return [
            'healthy' => $healthy,
            'status' => $healthy ? 'online' : 'offline',
            'message' => $healthy
                ? 'Layanan face recognition siap digunakan.'
                : $this->healthErrorMessage($this->lastHealthError),
            'base_url' => $this->baseUrl,
            'health_url' => $this->resolveHealthUrl($this->baseUrl),
            'register_path' => $this->registerPath,
            'verify_path' => $this->verifyPath,
            'identify_path' => $this->identifyPath,
            'timeout' => $this->timeout,
            'confidence_threshold' => (float) config('attendance.confidence_threshold', 0.8),
            'last_error' => $this->lastHealthError,
        ];
    }

    /* =====================================================
     | REGISTER FACE (BASE64)
     ===================================================== */
    public function registerFace(string $base64Image, int|string $employeeId, int|string $tenantId): array
    {
        $payload = [
            'employee_id' => (string) $employeeId,
            'user_id' => (string) $employeeId,
            'tenant_id' => (string) $tenantId,
        ];

        $useBase64 = $this->isBase64Endpoint($this->registerPath);
        $fallbackPath = $useBase64 ? $this->stripBase64Suffix($this->registerPath) : $this->registerPath;
        $fallbackPath = $fallbackPath !== $this->registerPath ? $fallbackPath : null;

        try {
            $response = $useBase64
                ? $this->postBase64Json($this->registerPath, $base64Image, $payload, true)
                : $this->postMultipart($this->registerPath, $base64Image, $payload, true);
        } catch (FaceApiBadResponseException $exception) {
            if (
                $useBase64
                && $fallbackPath !== null
                && $this->isMethodNotAllowedException($exception)
            ) {
                $response = $this->postMultipart($fallbackPath, $base64Image, $payload, true);
            } elseif (! $useBase64 && $this->looksLikeBase64Image($base64Image)) {
                $response = $this->postBase64Json($this->registerPath, $base64Image, $payload, true);
            } else {
                throw $exception;
            }
        }

        $normalized = $this->normalizePayload($response, 'register');

        if (
            $useBase64
            && $fallbackPath !== null
            && $this->shouldRetryWithMultipart($normalized)
        ) {
            $normalized = $this->normalizePayload(
                $this->postMultipart($fallbackPath, $base64Image, $payload, true),
                'register'
            );
        }

        if (
            ! $useBase64
            && $this->looksLikeBase64Image($base64Image)
            && $this->shouldRetryWithBase64($normalized)
        ) {
            $normalized = $this->normalizePayload(
                $this->postBase64Json($this->registerPath, $base64Image, $payload, true),
                'register'
            );
        }

        return $normalized;
    }

    private function stripBase64Suffix(string $path): string
    {
        $updated = Str::replaceLast('-base64', '', $path);
        $updated = Str::replaceLast('_base64', '', $updated);

        return $updated;
    }

    private function shouldRetryWithMultipart(array $payload): bool
    {
        $error = strtolower((string) ($payload['error'] ?? ''));
        $message = strtolower((string) ($payload['message'] ?? ''));
        $detail = strtolower((string) ($payload['detail'] ?? ''));
        $combined = trim($error . ' ' . $message . ' ' . $detail);

        if ($combined === '') {
            return false;
        }

        return str_contains($combined, 'method not allowed')
            || str_contains($combined, 'method_not_allowed');
    }

    private function isMethodNotAllowedException(FaceApiBadResponseException $exception): bool
    {
        if ($exception->statusCode() === 405) {
            return true;
        }

        $body = strtolower((string) $exception->responseBody());

        return $body !== '' && str_contains($body, 'method not allowed');
    }

    /* =====================================================
     | VERIFY FACE (BASE64) — ABSENSI
     ===================================================== */
    public function verifyFace(
        string $base64Image,
        ?string $employeeId = null,
        ?string $tenantId = null,
        ?float $threshold = null,
        ?float $margin = null,
    ): array
    {
        $payload = array_filter([
            'employee_id' => $employeeId !== null ? (string) $employeeId : null,
            'user_id' => $employeeId !== null ? (string) $employeeId : null,
            'tenant_id' => $tenantId !== null ? (string) $tenantId : null,
            'threshold' => $threshold,
            'margin' => $margin,
        ], static fn ($value) => $value !== null);

        $useBase64 = $this->isBase64Endpoint($this->verifyPath);
        $fallbackPath = $useBase64 ? $this->stripBase64Suffix($this->verifyPath) : $this->verifyPath;
        $fallbackPath = $fallbackPath !== $this->verifyPath ? $fallbackPath : null;

        try {
            $response = $useBase64
                ? $this->postBase64Json($this->verifyPath, $base64Image, $payload, true)
                : $this->postMultipart($this->verifyPath, $base64Image, $payload, true);
        } catch (FaceApiBadResponseException $exception) {
            if (
                $useBase64
                && $fallbackPath !== null
                && $this->isMethodNotAllowedException($exception)
            ) {
                $response = $this->postMultipart($fallbackPath, $base64Image, $payload, true);
            } elseif (! $useBase64 && $this->looksLikeBase64Image($base64Image)) {
                $response = $this->postBase64Json($this->verifyPath, $base64Image, $payload, true);
            } else {
                throw $exception;
            }
        }

        $normalized = $this->normalizePayload($response, 'verify');

        if (
            $useBase64
            && $fallbackPath !== null
            && $this->shouldRetryWithMultipart($normalized)
        ) {
            $normalized = $this->normalizePayload(
                $this->postMultipart($fallbackPath, $base64Image, $payload, true),
                'verify'
            );
        }

        if (
            ! $useBase64
            && $this->looksLikeBase64Image($base64Image)
            && $this->shouldRetryWithBase64($normalized)
        ) {
            $normalized = $this->normalizePayload(
                $this->postBase64Json($this->verifyPath, $base64Image, $payload, true),
                'verify'
            );
        }

        return $normalized;
    }

    /* =====================================================
     | IDENTIFY FACE (OPTIONAL, BASE64)
     ===================================================== */
    public function identifyFace(
        string $base64Image,
        ?string $tenantId = null,
        ?float $threshold = null,
        ?float $margin = null,
    ): array
    {
        $payload = [
            'tenant_id' => $tenantId !== null ? (string) $tenantId : null,
            'threshold' => $threshold,
            'margin' => $margin,
        ];
        $useBase64 = $this->isBase64Endpoint($this->identifyPath);
        $fallbackPath = $useBase64 ? $this->stripBase64Suffix($this->identifyPath) : $this->identifyPath;
        $fallbackPath = $fallbackPath !== $this->identifyPath ? $fallbackPath : null;

        try {
            $response = $useBase64
                ? $this->postBase64Json($this->identifyPath, $base64Image, $payload, true)
                : $this->postMultipart($this->identifyPath, $base64Image, $payload, true);
        } catch (FaceApiBadResponseException $exception) {
            if (
                $useBase64
                && $fallbackPath !== null
                && $this->isMethodNotAllowedException($exception)
            ) {
                $response = $this->postMultipart($fallbackPath, $base64Image, $payload, true);
            } elseif (! $useBase64 && $this->looksLikeBase64Image($base64Image)) {
                $response = $this->postBase64Json($this->identifyPath, $base64Image, $payload, true);
            } else {
                throw $exception;
            }
        }

        $normalized = $this->normalizePayload($response, 'identify');

        if (
            $useBase64
            && $fallbackPath !== null
            && $this->shouldRetryWithMultipart($normalized)
        ) {
            $normalized = $this->normalizePayload(
                $this->postMultipart($fallbackPath, $base64Image, $payload, true),
                'identify'
            );
        }

        if (
            ! $useBase64
            && $this->looksLikeBase64Image($base64Image)
            && $this->shouldRetryWithBase64($normalized)
        ) {
            $normalized = $this->normalizePayload(
                $this->postBase64Json($this->identifyPath, $base64Image, $payload, true),
                'identify'
            );
        }

        return $normalized;
    }

    /* =====================================================
     | CORE HTTP JSON POST
     ===================================================== */
    private function postMultipart(
        string $path,
        string|UploadedFile $image,
        array $payload,
        bool $allowErrorPayload = false,
    ): array
    {
        if ($this->isInCooldown()) {
            throw new FaceApiUnavailableException('Face API unavailable', null);
        }

        $url = $this->resolveUrl($path);
        $requestUrl = $url;
        [$contents, $filename] = $this->resolveImagePayload($image);

        try {
            $result = $this->sendMultipartRequest($url, $contents, $filename, $payload);
            $response = $result['response'];
            $requestUrl = $result['url'];
        } catch (ConnectionException $e) {
            $alternateResponse = $this->attemptPostMultipartWithAlternateBaseUrls($path, $contents, $filename, $payload);
            if ($alternateResponse) {
                $response = $alternateResponse['response'];
                $requestUrl = $alternateResponse['url'];
            } else {
                $fallbackUrl = $this->fallbackToHttp($url);
                if ($fallbackUrl !== null) {
                    try {
                        $result = $this->sendMultipartRequest($fallbackUrl, $contents, $filename, $payload);
                        $response = $result['response'];
                        $requestUrl = $result['url'];
                        $this->applyHttpFallback($requestUrl);
                    } catch (ConnectionException $fallbackException) {
                        $this->logConnectionFailure('Face API connection failed', $url, $e);

                        throw new FaceApiUnavailableException('Face API unavailable', $e);
                    }
                } else {
                    $this->logConnectionFailure('Face API connection failed', $url, $e);

                    throw new FaceApiUnavailableException('Face API unavailable', $e);
                }
            }
        }

        $json = $response->json();

        if (! $response->ok()) {
            Log::warning('Face API bad response', [
                'url' => $requestUrl,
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

    private function postBase64Json(
        string $path,
        string $base64Image,
        array $payload,
        bool $allowErrorPayload = false,
    ): array
    {
        if ($this->isInCooldown()) {
            throw new FaceApiUnavailableException('Face API unavailable', null);
        }

        $url = $this->resolveUrl($path);
        $requestUrl = $url;
        $payload = array_merge($payload, ['image' => $this->normalizeBase64Image($base64Image)]);

        try {
            $result = $this->sendBase64Request($url, $payload);
            $response = $result['response'];
            $requestUrl = $result['url'];
        } catch (ConnectionException $e) {
            $alternateResponse = $this->attemptPostBase64WithAlternateBaseUrls($path, $payload);
            if ($alternateResponse) {
                $response = $alternateResponse['response'];
                $requestUrl = $alternateResponse['url'];
            } else {
                $fallbackUrl = $this->fallbackToHttp($url);
                if ($fallbackUrl !== null) {
                    try {
                        $result = $this->sendBase64Request($fallbackUrl, $payload);
                        $response = $result['response'];
                        $requestUrl = $result['url'];
                        $this->applyHttpFallback($requestUrl);
                    } catch (ConnectionException $fallbackException) {
                        $this->logConnectionFailure('Face API connection failed', $url, $e);

                        throw new FaceApiUnavailableException('Face API unavailable', $e);
                    }
                } else {
                    $this->logConnectionFailure('Face API connection failed', $url, $e);

                    throw new FaceApiUnavailableException('Face API unavailable', $e);
                }
            }
        }

        $json = $response->json();

        if (! $response->ok()) {
            Log::warning('Face API bad response', [
                'url' => $requestUrl,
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
    private function normalizePayload(array $payload, string $context): array
    {
        $out = $payload;

        if (isset($payload['data']) && is_array($payload['data'])) {
            $out = $payload['data'];
        }

        if (! array_key_exists('matched', $out)) {
            $out['matched'] =
                $out['is_match']
                ?? $out['verified']
                ?? $out['match']
                ?? null;
        }

        if (! array_key_exists('registered', $out)) {
            $status = $out['status'] ?? $out['result'] ?? null;
            $out['registered'] = match (true) {
                is_bool($out['success'] ?? null) => (bool) $out['success'],
                is_bool($out['registered'] ?? null) => (bool) $out['registered'],
                is_string($status) => in_array(strtolower($status), ['registered', 'success', 'ok'], true),
                default => $context === 'register' ? null : false,
            };
        }

        if (! array_key_exists('error', $out)) {
            $out['error'] = $out['message'] ?? null;
        }

        if (! array_key_exists('detail', $out)) {
            $out['detail'] = $out['detail_message'] ?? null;
        }

        if (! array_key_exists('confidence', $out)) {
            $out['confidence'] =
                $out['confidence_score']
                ?? $out['similarity']
                ?? $out['score']
                ?? $out['probability']
                ?? null;
        }

        $userId = $out['user_id'] ?? null;
        if ($userId === null || $userId === '') {
            $userId =
                $out['employee_id']
                ?? $out['employeeId']
                ?? $out['employeeID']
                ?? $out['userId']
                ?? $out['userID']
                ?? $out['person_id']
                ?? $out['personId']
                ?? $out['subject_id']
                ?? $out['subjectId']
                ?? $out['identity_id']
                ?? $out['identityId']
                ?? $out['id']
                ?? $this->extractUserIdFromNested($out);
        }

        $out['user_id'] = $this->normalizeUserId($userId);

        if (! array_key_exists('faces_detected', $out)) {
            $out['faces_detected'] =
                $out['face_count']
                ?? $out['facesDetected']
                ?? null;
        }

        $out['error'] = $this->normalizeErrorCode($out, $context);

        return $out;
    }

    private function normalizeErrorCode(array $payload, string $context): ?string
    {
        $rawError = $payload['error'] ?? null;

        if ($this->isLivenessFailed($payload)) {
            return 'liveness_failed';
        }

        if (! is_string($rawError) || trim($rawError) === '') {
            return null;
        }

        $error = strtolower(trim($rawError));
        $combined = strtolower(trim(implode(' ', array_filter([
            $error,
            is_string($payload['detail'] ?? null) ? (string) $payload['detail'] : null,
            is_string($payload['message'] ?? null) ? (string) $payload['message'] : null,
            $context,
        ]))));

        $livenessKeywords = [
            'liveness',
            'spoof',
            'fake',
            'photo',
            'screen',
            'printed',
            'replay',
        ];

        foreach ($livenessKeywords as $keyword) {
            if (str_contains($combined, $keyword)) {
                return 'liveness_failed';
            }
        }

        return $error;
    }

    private function isLivenessFailed(array $payload): bool
    {
        foreach (['liveness_passed', 'liveness', 'is_live', 'live', 'is_real_face', 'real_face'] as $key) {
            if (! array_key_exists($key, $payload)) {
                continue;
            }

            $value = $payload[$key];
            if ($this->isBooleanLike($value) && ! filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                return true;
            }
        }

        foreach (['liveness_score', 'anti_spoof_score', 'spoof_score'] as $scoreKey) {
            if (! array_key_exists($scoreKey, $payload) || ! is_numeric($payload[$scoreKey])) {
                continue;
            }

            if ((float) $payload[$scoreKey] < 0.5) {
                return true;
            }
        }

        return false;
    }

    private function isBooleanLike(mixed $value): bool
    {
        if (is_bool($value) || is_int($value) || is_float($value)) {
            return true;
        }

        if (! is_string($value)) {
            return false;
        }

        return in_array(strtolower(trim($value)), ['true', 'false', '1', '0', 'yes', 'no'], true);
    }

    private function extractUserIdFromNested(array $payload): mixed
    {
        foreach (['user', 'employee', 'person', 'subject', 'identity'] as $key) {
            if (! isset($payload[$key]) || ! is_array($payload[$key])) {
                continue;
            }

            $candidate = $this->extractUserIdFromArray($payload[$key]);
            if ($candidate !== null && $candidate !== '') {
                return $candidate;
            }
        }

        return null;
    }

    private function extractUserIdFromArray(array $payload): mixed
    {
        return $payload['user_id']
            ?? $payload['employee_id']
            ?? $payload['employeeId']
            ?? $payload['employeeID']
            ?? $payload['userId']
            ?? $payload['userID']
            ?? $payload['person_id']
            ?? $payload['personId']
            ?? $payload['subject_id']
            ?? $payload['subjectId']
            ?? $payload['identity_id']
            ?? $payload['identityId']
            ?? $payload['id']
            ?? null;
    }

    private function normalizeUserId(mixed $userId): mixed
    {
        if (is_array($userId)) {
            $userId = $this->extractUserIdFromArray($userId);
        }

        if (is_string($userId)) {
            $trimmed = trim($userId);
            if ($trimmed === '') {
                return null;
            }

            if (is_numeric($trimmed)) {
                return (int) $trimmed;
            }

            return $trimmed;
        }

        if (is_float($userId)) {
            return (int) $userId;
        }

        return $userId;
    }

    private function resolveUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return $this->baseUrl . '/' . ltrim($path, '/');
    }

    private function resolveUrlForBase(string $baseUrl, string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }

    private function resolveHealthUrl(string $baseUrl): string
    {
        if (! empty($this->healthUrlOverride)) {
            if (str_starts_with($this->healthUrlOverride, 'http://') || str_starts_with($this->healthUrlOverride, 'https://')) {
                return $this->healthUrlOverride;
            }

            return $this->resolveUrlForBase($baseUrl, $this->healthUrlOverride);
        }

        return $this->resolveUrlForBase($baseUrl, $this->healthPath);
    }

    private function fallbackToHttp(string $url): ?string
    {
        if (! str_starts_with($url, 'https://')) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['host'])) {
            return null;
        }

        return $this->buildUrlWithScheme($parts, 'http');
    }

    private function applyHttpFallback(string $fallbackUrl): void
    {
        $this->baseUrl = $this->replaceSchemeIfSameHost($this->baseUrl, $fallbackUrl, 'http');
        $this->cooldownCacheKey = $this->buildCooldownCacheKey($this->baseUrl);
    }

    private function replaceSchemeIfSameHost(string $url, string $referenceUrl, string $scheme): string
    {
        $urlParts = parse_url($url);
        $referenceParts = parse_url($referenceUrl);

        if ($urlParts === false || $referenceParts === false) {
            return $url;
        }

        if (! isset($urlParts['host'], $referenceParts['host'])) {
            return $url;
        }

        $urlPort = $urlParts['port'] ?? null;
        $referencePort = $referenceParts['port'] ?? null;

        if ($urlParts['host'] !== $referenceParts['host']) {
            return $url;
        }

        if ($urlPort !== $referencePort) {
            return $url;
        }

        return $this->buildUrlWithScheme($urlParts, $scheme);
    }

    private function buildUrlWithScheme(array $parts, string $scheme): string
    {
        $origin = $scheme . '://' . $parts['host'];
        if (isset($parts['port'])) {
            $origin .= ':' . $parts['port'];
        }
        $path = $parts['path'] ?? '';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        return $origin . $path . $query;
    }

    private function normalizeBaseUrls(array $baseUrls, array $endpointPaths): array
    {
        $normalized = [];

        foreach ($baseUrls as $baseUrl) {
            $value = trim((string) $baseUrl);
            if ($value === '') {
                continue;
            }

            $expanded = $this->expandBaseUrlVariants(rtrim($value, '/'));
            foreach ($expanded as $candidate) {
                $normalized[] = $this->normalizeBaseUrl($candidate, $endpointPaths);
            }
        }

        $unique = array_values(array_unique($normalized));

        return $unique ?: [rtrim((string) config('attendance.face_api_url'), '/')];
    }

    private function normalizeBaseUrl(string $baseUrl, array $endpointPaths): string
    {
        $parts = parse_url($baseUrl);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return $baseUrl;
        }

        $basePath = '/' . ltrim($parts['path'] ?? '', '/');
        $basePath = rtrim($basePath, '/');

        if ($basePath === '') {
            return $baseUrl;
        }

        $matchesEndpoint = false;

        foreach ($endpointPaths as $endpointPath) {
            $endpoint = '/' . ltrim($endpointPath, '/');
            if ($endpoint === $basePath || Str::startsWith($endpoint, $basePath . '-')) {
                $matchesEndpoint = true;
                break;
            }
        }

        if (! $matchesEndpoint) {
            return $baseUrl;
        }

        $origin = $parts['scheme'] . '://' . $parts['host'];
        if (isset($parts['port'])) {
            $origin .= ':' . $parts['port'];
        }

        return $origin;
    }

    private function expandBaseUrlVariants(string $baseUrl): array
    {
        $parts = parse_url($baseUrl);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return [$baseUrl];
        }

        $variants = [$baseUrl];
        $host = strtolower($parts['host']);
        $port = $parts['port'] ?? null;

        if ($port !== null && ! in_array($host, ['localhost', '127.0.0.1', '0.0.0.0'], true)) {
            $origin = $parts['scheme'] . '://' . $parts['host'];
            $path = $parts['path'] ?? '';
            $query = isset($parts['query']) ? '?' . $parts['query'] : '';
            $variants[] = $origin . $path . $query;
        }

        return $variants;
    }

    private function attemptHealthWithAlternateBaseUrls(): ?array
    {
        foreach ($this->baseUrls as $baseUrl) {
            if ($baseUrl === $this->baseUrl) {
                continue;
            }

            $url = $this->resolveHealthUrl($baseUrl);
            try {
                $response = Http::timeout($this->timeout)->get($url);
                $this->switchBaseUrl($baseUrl);

                return ['response' => $response, 'url' => $url];
            } catch (ConnectionException $alternateException) {
                $fallbackUrl = $this->fallbackToHttp($url);
                if ($fallbackUrl !== null) {
                    try {
                        $response = Http::timeout($this->timeout)->get($fallbackUrl);
                        $this->switchBaseUrl($baseUrl);
                        $this->applyHttpFallback($fallbackUrl);

                        return ['response' => $response, 'url' => $url];
                    } catch (ConnectionException $fallbackException) {
                        continue;
                    }
                }
            }
        }

        return null;
    }

    private function attemptPostMultipartWithAlternateBaseUrls(
        string $path,
        string $contents,
        string $filename,
        array $payload,
    ): ?array
    {
        foreach ($this->baseUrls as $baseUrl) {
            if ($baseUrl === $this->baseUrl) {
                continue;
            }

            $url = $this->resolveUrlForBase($baseUrl, $path);

            try {
                $result = $this->sendMultipartRequest($url, $contents, $filename, $payload);
                $response = $result['response'];
                $url = $result['url'];
                $this->switchBaseUrl($baseUrl);

                return ['response' => $response, 'url' => $url];
            } catch (ConnectionException $alternateException) {
                $fallbackUrl = $this->fallbackToHttp($url);
                if ($fallbackUrl !== null) {
                    try {
                        $result = $this->sendMultipartRequest($fallbackUrl, $contents, $filename, $payload);
                        $response = $result['response'];
                        $url = $result['url'];
                        $this->switchBaseUrl($baseUrl);
                        $this->applyHttpFallback($url);

                        return ['response' => $response, 'url' => $url];
                    } catch (ConnectionException $fallbackException) {
                        continue;
                    }
                }
            }
        }

        return null;
    }

    private function attemptPostBase64WithAlternateBaseUrls(
        string $path,
        array $payload,
    ): ?array
    {
        foreach ($this->baseUrls as $baseUrl) {
            if ($baseUrl === $this->baseUrl) {
                continue;
            }

            $url = $this->resolveUrlForBase($baseUrl, $path);

            try {
                $result = $this->sendBase64Request($url, $payload);
                $response = $result['response'];
                $url = $result['url'];
                $this->switchBaseUrl($baseUrl);

                return ['response' => $response, 'url' => $url];
            } catch (ConnectionException $alternateException) {
                $fallbackUrl = $this->fallbackToHttp($url);
                if ($fallbackUrl !== null) {
                    try {
                        $result = $this->sendBase64Request($fallbackUrl, $payload);
                        $response = $result['response'];
                        $url = $result['url'];
                        $this->switchBaseUrl($baseUrl);
                        $this->applyHttpFallback($url);

                        return ['response' => $response, 'url' => $url];
                    } catch (ConnectionException $fallbackException) {
                        continue;
                    }
                }
            }
        }

        return null;
    }

    private function switchBaseUrl(string $baseUrl): void
    {
        $this->baseUrl = $baseUrl;
        $this->cooldownCacheKey = $this->buildCooldownCacheKey($this->baseUrl);
    }

    private function sendMultipartRequest(
        string $url,
        string $contents,
        string $filename,
        array $payload,
    ): array
    {
        $response = Http::timeout($this->timeout)
            ->acceptJson()
            ->withOptions(['allow_redirects' => false])
            ->attach('image', $contents, $filename)
            ->post($url, $payload);

        $redirectUrl = $this->resolveRedirectUrl($url, $response);
        if ($redirectUrl !== null) {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->withOptions(['allow_redirects' => false])
                ->attach('image', $contents, $filename)
                ->post($redirectUrl, $payload);

            return ['response' => $response, 'url' => $redirectUrl];
        }

        return ['response' => $response, 'url' => $url];
    }

    private function sendBase64Request(string $url, array $payload): array
    {
        $response = Http::timeout($this->timeout)
            ->acceptJson()
            ->asJson()
            ->withOptions(['allow_redirects' => false])
            ->post($url, $payload);

        $redirectUrl = $this->resolveRedirectUrl($url, $response);
        if ($redirectUrl !== null) {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->asJson()
                ->withOptions(['allow_redirects' => false])
                ->post($redirectUrl, $payload);

            return ['response' => $response, 'url' => $redirectUrl];
        }

        return ['response' => $response, 'url' => $url];
    }

    private function resolveRedirectUrl(string $requestUrl, Response $response): ?string
    {
        if (! $response->redirect()) {
            return null;
        }

        $location = $response->header('Location');
        if (! is_string($location) || $location === '') {
            return null;
        }

        if (str_starts_with($location, 'http://') || str_starts_with($location, 'https://')) {
            return $location;
        }

        $parts = parse_url($requestUrl);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $origin = $parts['scheme'] . '://' . $parts['host'];
        if (isset($parts['port'])) {
            $origin .= ':' . $parts['port'];
        }

        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }

        $path = $parts['path'] ?? '';
        $directory = '';
        if ($path !== '') {
            $directory = rtrim(substr($path, 0, strrpos($path, '/') ?: 0), '/');
        }

        return $origin . ($directory !== '' ? '/' . $directory : '') . '/' . ltrim($location, '/');
    }

    private function resolveImagePayload(string|UploadedFile $image): array
    {
        if ($image instanceof UploadedFile) {
            return [
                file_get_contents($image->getRealPath()),
                $image->getClientOriginalName() ?: 'face-recognition.jpg',
            ];
        }

        if (preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/i', trim($image), $matches) === 1) {
            $extension = match ($matches[1]) {
                'jpeg', 'jpg' => 'jpg',
                'webp' => 'webp',
                default => 'png',
            };
            $encodedImage = substr($image, strpos($image, ',') + 1);
        } else {
            $extension = 'jpg';
            $encodedImage = $image;
        }

        $decodedImage = base64_decode($encodedImage, true);

        if ($decodedImage === false) {
            throw new FaceApiBadResponseException('Invalid base64 payload');
        }

        return [$decodedImage, Str::uuid() . '.' . $extension];
    }

    private function normalizeBase64Image(string $image): string
    {
        $image = trim($image);

        if (preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/i', $image) === 1) {
            return $image;
        }

        if (base64_decode($image, true) !== false) {
            return 'data:image/jpeg;base64,' . $image;
        }

        return $image;
    }

    private function isBase64Endpoint(string $path): bool
    {
        return str_contains($path, 'base64');
    }

    private function looksLikeBase64Image(string $image): bool
    {
        if (preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/i', trim($image)) === 1) {
            return true;
        }

        return base64_decode($image, true) !== false;
    }

    private function shouldRetryWithBase64(array $payload): bool
    {
        $error = strtolower((string) ($payload['error'] ?? ''));
        $message = strtolower((string) ($payload['message'] ?? ''));
        $combined = trim($error . ' ' . $message);

        if ($combined === '') {
            return false;
        }

        return str_contains($combined, 'image required')
            || str_contains($combined, 'missing image')
            || str_contains($combined, 'invalid image')
            || str_contains($combined, 'invalid_image');
    }

    private function healthErrorMessage(?string $error): string
    {
        return match ($error) {
            'connection_failed' => 'Tidak dapat terhubung ke layanan face recognition.',
            'cooldown' => 'Layanan face recognition sedang tidak tersedia. Mencoba ulang sebentar lagi.',
            'bad_response' => 'Layanan face recognition merespons tidak valid.',
            default => 'Layanan face recognition sedang bermasalah.',
        };
    }

    private function logConnectionFailure(string $message, string $url, ConnectionException $exception): void
    {
        $level = app()->environment('production') ? 'info' : 'warning';

        Log::log($level, $message, [
            'url' => $url,
            'exception' => $exception->getMessage(),
        ]);

        $this->recordCooldown();
    }

    private function recordCooldown(): void
    {
        if ($this->cooldownSeconds <= 0) {
            return;
        }

        Cache::put($this->cooldownCacheKey, now()->timestamp, $this->cooldownSeconds);
    }

    private function isInCooldown(): bool
    {
        if ($this->cooldownSeconds <= 0) {
            return false;
        }

        $lastFailure = Cache::get($this->cooldownCacheKey);
        if (! is_int($lastFailure)) {
            return false;
        }

        return (now()->timestamp - $lastFailure) < $this->cooldownSeconds;
    }

    private function buildCooldownCacheKey(string $baseUrl): string
    {
        return 'face_api:cooldown:' . md5($baseUrl);
    }
}
