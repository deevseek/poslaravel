<?php

return [
    'api_token' => env('JARVIS_API_TOKEN'),

    'allowed_origins' => array_values(array_filter(array_map(
        static fn (string $origin): string => rtrim(trim($origin), '/'),
        explode(',', (string) env(
            'JARVIS_ALLOWED_ORIGINS',
            'https://deevseek.github.io,https://kontrolserver.profesionalservis.my.id'
        ))
    ))),

    'presence' => [
        'heartbeat_seconds' => max(15, (int) env('JARVIS_PRESENCE_HEARTBEAT_SECONDS', 30)),
        'online_seconds' => max(30, (int) env('JARVIS_PRESENCE_ONLINE_SECONDS', 75)),
        'idle_seconds' => max(60, (int) env('JARVIS_PRESENCE_IDLE_SECONDS', 180)),
        'default_limit' => max(10, min(200, (int) env('JARVIS_PRESENCE_DEFAULT_LIMIT', 50))),
    ],
];
