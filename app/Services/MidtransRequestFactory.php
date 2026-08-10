<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class MidtransRequestFactory
{
    public static function make(string $baseUrl, string $serverKey, string $operation, ?string $orderId = null): PendingRequest
    {
        $retryNumber = 0;

        return Http::baseUrl($baseUrl)
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(15)
            ->retry(
                5,
                fn (int $attempt): int => [100, 250, 500, 1000, 1500][$attempt - 1] ?? 1500,
                function ($exception) use ($baseUrl, $operation, $orderId, &$retryNumber): bool {
                    if (! $exception instanceof ConnectionException) {
                        return false;
                    }

                    $retryNumber++;
                    Log::warning('Retrying Midtrans request after connection failure.', [
                        'service' => 'midtrans',
                        'operation' => $operation,
                        'order_id' => $orderId,
                        'environment' => str_contains($baseUrl, 'sandbox') ? 'sandbox' : 'production',
                        'exception' => $exception::class,
                        'error' => $exception->getMessage(),
                        'retry_number' => $retryNumber,
                    ]);

                    return true;
                }
            )
            ->withBasicAuth($serverKey, '');
    }

    public static function idempotencyKey(string $orderId): string
    {
        return 'snap-'.substr(hash('sha256', $orderId), 0, 41);
    }
}
