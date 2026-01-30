<?php

return [
    // BASE URL SAJA, TANPA PATH (php-python-face-recognition)
    'face_api_url' => env('FACE_API_URL', 'http://127.0.0.1:8001'),

    'face_api_health_url' => env(
        'FACE_API_HEALTH_URL',
        'http://127.0.0.1:8001/health'
    ),

    // PATHS UNTUK ENDPOINT
    'face_api_register_path' => env('FACE_API_REGISTER_PATH', '/register-face'),
    'face_api_verify_path' => env('FACE_API_VERIFY_PATH', '/verify-face-base64'),
    'face_api_identify_path' => env('FACE_API_IDENTIFY_PATH', '/identify-face-base64'),

    'timeout' => (int) env('FACE_API_TIMEOUT', 20),

    // optional, tidak mengganggu FastAPI
    'confidence_threshold' => (float) env('FACE_CONFIDENCE_THRESHOLD', 0.8),
];
