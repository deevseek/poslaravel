<?php

return [

    'default' => env('BROADCAST_CONNECTION', 'null'),

    'skip_when_server_down' => env('BROADCAST_SKIP_WHEN_SERVER_DOWN', true),

    'server_connect_timeout' => env('BROADCAST_SERVER_CONNECT_TIMEOUT', 0.2),

    'connections' => [

        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY'),
            'secret' => env('REVERB_APP_SECRET'),
            'app_id' => env('REVERB_APP_ID'),
            'options' => [
                'host' => env('REVERB_HOST', '127.0.0.1'),
                'port' => env('REVERB_PORT', 443),
                'scheme' => env('REVERB_SCHEME', 'https'),
                'useTLS' => env('REVERB_SCHEME', 'https') === 'https',
            ],
            'client_options' => [
                // Guzzle client options: https://docs.guzzlephp.org/en/stable/request-options.html
                'connect_timeout' => env('BROADCAST_CLIENT_CONNECT_TIMEOUT', 2),
                'timeout' => env('BROADCAST_CLIENT_TIMEOUT', 5),
            ],
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
