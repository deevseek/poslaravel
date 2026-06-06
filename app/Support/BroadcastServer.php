<?php

namespace App\Support;

class BroadcastServer
{
    /**
     * Determine whether realtime broadcasting should attempt to contact the
     * configured socket server. If the server is known to be unavailable we can
     * skip the broadcast job and keep the main business flow from failing.
     */
    public static function acceptsConnections(): bool
    {
        $connection = config('broadcasting.default', 'null');

        if (! config('broadcasting.skip_when_server_down', true)) {
            return true;
        }

        if (! in_array($connection, ['reverb', 'pusher'], true)) {
            return true;
        }

        $options = config("broadcasting.connections.{$connection}.options", []);
        $host = $options['host'] ?? null;
        $port = (int) ($options['port'] ?? 0);

        if (! is_string($host) || trim($host) === '' || $port < 1) {
            return false;
        }

        $host = self::normaliseHost($host);
        $timeout = (float) config('broadcasting.server_connect_timeout', 0.2);
        $timeout = $timeout > 0 ? $timeout : 0.2;

        $errorNumber = 0;
        $errorMessage = '';
        $socket = @fsockopen($host, $port, $errorNumber, $errorMessage, $timeout);

        if (! is_resource($socket)) {
            return false;
        }

        fclose($socket);

        return true;
    }

    private static function normaliseHost(string $host): string
    {
        $host = trim($host);

        if (str_starts_with($host, 'http://') || str_starts_with($host, 'https://')) {
            $host = parse_url($host, PHP_URL_HOST) ?: $host;
        }

        return trim($host, '[]');
    }
}
