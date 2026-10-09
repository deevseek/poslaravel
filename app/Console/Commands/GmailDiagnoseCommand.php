<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

class GmailDiagnoseCommand extends Command
{
    protected $signature = 'gmail:diagnose {--send= : Alamat email tujuan untuk pengiriman email uji}';

    protected $description = 'Periksa konfigurasi dan refresh token OAuth Gmail API Profesional Servis';

    public function handle(): int
    {
        $clientId = (string) config('gmail.client_id');
        $clientSecret = (string) config('gmail.client_secret');
        $refreshToken = (string) config('gmail.refresh_token');
        $address = (string) config('gmail.address');

        $this->newLine();
        $this->line('GMAIL API - PROFESIONAL SERVIS');
        $this->newLine();
        $this->line(sprintf('MAIL_MAILER                : %s', config('mail.default') ?: 'MISSING'));
        $this->line(sprintf('GOOGLE_GMAIL_CLIENT_ID     : %s', $this->configurationStatus($clientId)));
        $this->line(sprintf('GOOGLE_GMAIL_CLIENT_SECRET : %s', $this->configurationStatus($clientSecret)));
        $this->line(sprintf('GOOGLE_GMAIL_REFRESH_TOKEN : %s', $this->configurationStatus($refreshToken)));
        $this->line(sprintf('GOOGLE_GMAIL_ADDRESS       : %s', $address !== '' ? $address : 'MISSING'));
        $this->newLine();

        if ($clientId === '' || $clientSecret === '' || $refreshToken === '') {
            $this->error('[FAIL] Konfigurasi OAuth Gmail API belum lengkap.');

            return self::FAILURE;
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->connectTimeout(10)
                ->timeout(20)
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'refresh_token' => $refreshToken,
                    'grant_type' => 'refresh_token',
                ]);
        } catch (Throwable) {
            $this->error('[FAIL] Tidak dapat terhubung ke endpoint OAuth Google. Periksa koneksi server dan coba lagi.');

            return self::FAILURE;
        }

        $error = $this->responseError($response->json('error'));
        $errorDescription = $this->responseError($response->json('error_description'));
        $accessTokenAvailable = is_string($response->json('access_token'))
            && $response->json('access_token') !== '';

        if (! $response->successful() || ! $accessTokenAvailable) {
            if ($error === 'invalid_grant') {
                $this->invalidGrantOutput($error, $errorDescription);
            } else {
                $this->error('[FAIL] OAuth Gmail API gagal. HTTP '.$response->status());
                if ($error !== '') {
                    $this->line('Google:');
                    $this->line($error);
                    if ($errorDescription !== '') {
                        $this->line($errorDescription);
                    }
                }
            }

            return self::FAILURE;
        }

        $this->info('[PASS] OAuth refresh token valid');
        $this->info('[PASS] Access token berhasil diperoleh');

        $recipient = $this->option('send');
        if (! is_string($recipient) || $recipient === '') {
            return self::SUCCESS;
        }

        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('[FAIL] Alamat email untuk --send tidak valid.');

            return self::INVALID;
        }

        try {
            Mail::mailer('gmail_api')->raw(
                'Email uji Gmail API Profesional Servis berhasil dikirim.',
                function ($message) use ($recipient, $address): void {
                    $message->to($recipient)
                        ->from($address, (string) config('mail.from.name'))
                        ->subject('Tes Gmail API - Profesional Servis');
                }
            );
        } catch (Throwable $exception) {
            $this->error('[FAIL] Email uji gagal dikirim: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('[PASS] Email uji berhasil dikirim ke '.$recipient);

        return self::SUCCESS;
    }

    private function configurationStatus(string $value): string
    {
        return $value !== '' ? 'SET' : 'MISSING';
    }

    private function responseError(mixed $error): string
    {
        return is_string($error) ? $error : '';
    }

    private function invalidGrantOutput(string $error, string $errorDescription): void
    {
        $this->error('[FAIL] GOOGLE_GMAIL_REFRESH_TOKEN tidak valid.');
        $this->newLine();
        $this->line('Google:');
        $this->line($error);
        $this->line($errorDescription !== '' ? $errorDescription : 'Refresh token ditolak oleh Google.');
        $this->newLine();
        $this->line('TINDAKAN ADMIN:');
        $this->line('Buat refresh token OAuth Google baru menggunakan OAuth Client ID');
        $this->line('yang sama, lalu update GOOGLE_GMAIL_REFRESH_TOKEN di server.');
        $this->newLine();
        $this->line('Setelah itu jalankan:');
        $this->newLine();
        $this->line('php artisan optimize:clear');
        $this->line('php artisan config:cache');
        $this->line('php artisan gmail:diagnose');
    }
}
