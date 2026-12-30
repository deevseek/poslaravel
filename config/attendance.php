<?php

$faceApiBaseUrl = rtrim(
    (string) env('FACE_API_URL', env('FACE_RECOGNITION_BASE_URL', 'http://127.0.0.1:8001')),
    '/'
);
$faceApiHealthUrl = (string) env('FACE_API_HEALTH_URL', $faceApiBaseUrl . '/health');
$faceApiHealthPath = (string) env('FACE_API_HEALTH_PATH', '/health');
$faceApiTimeout = (int) env('FACE_API_TIMEOUT', env('FACE_RECOGNITION_TIMEOUT', 20));
$faceApiUrls = array_values(array_filter(array_map(
    static fn ($value) => trim($value),
    explode(',', (string) env('FACE_API_URLS', $faceApiBaseUrl))
)));

return [
    // BASE URL SAJA, TANPA PATH (php-python-face-recognition)
    'face_api_url' => $faceApiBaseUrl,
    'face_api_urls' => $faceApiUrls ?: [$faceApiBaseUrl],

    'face_api_health_url' => $faceApiHealthUrl,
    'face_api_health_path' => $faceApiHealthPath,

    // PATHS UNTUK ENDPOINT
    'face_api_register_path' => env('FACE_API_REGISTER_PATH', '/register-face-base64'),
    'face_api_verify_path' => env('FACE_API_VERIFY_PATH', '/verify-face-base64'),
    'face_api_identify_path' => env('FACE_API_IDENTIFY_PATH', '/identify-face-base64'),

    'timeout' => $faceApiTimeout,

    // Threshold cosine ArcFace. Python service memakai nilai yang sama
    // (dikirim per request sebagai `threshold`), jadi satu sumber kebenaran.
    'confidence_threshold' => (float) env('FACE_CONFIDENCE_THRESHOLD', 0.45),

    // Margin 1:N untuk menolak match ambigu antar karyawan.
    'match_margin' => (float) env('FACE_MATCH_MARGIN', 0.10),

    // waktu cooldown (detik) sebelum mencoba ulang saat koneksi gagal
    'cooldown_seconds' => (int) env('FACE_API_COOLDOWN_SECONDS', 30),
];
