<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

class GmailApiTransport extends AbstractTransport
{
    public function __construct(
        protected string $clientId,
        protected string $clientSecret,
        protected string $refreshToken,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        try {
            $accessToken = $this->getAccessToken();

            /*
             * Symfony sudah membentuk email lengkap:
             * From, To, Cc, Bcc, Subject, HTML, text, attachment, dll.
             * Kita kirim MIME tersebut apa adanya ke Gmail API.
             */
            $mime = $message->getOriginalMessage()->toString();

            $raw = rtrim(
                strtr(base64_encode($mime), '+/', '-_'),
                '='
            );

            $sendResponse = Http::withToken($accessToken)
                ->acceptJson()
                ->connectTimeout(10)
                ->timeout(30)
                ->post(
                    'https://gmail.googleapis.com/gmail/v1/users/me/messages/send',
                    [
                        'raw' => $raw,
                    ]
                );

            if (! $sendResponse->successful()) {
                $error = $this->responseError($sendResponse->json('error'));
                $errorDescription = $this->responseError($sendResponse->json('error_description'));

                Log::error('Gmail API menolak pengiriman email.', [
                    'http_status' => $sendResponse->status(),
                    'oauth_error' => $error,
                    'oauth_error_description' => $errorDescription,
                ]);

                throw new TransportException(
                    'Gagal mengirim email melalui Gmail API. HTTP '.$sendResponse->status()
                    .($error !== '' ? ' ('.$error.')' : '')
                );
            }
        } catch (TransportException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new TransportException(
                'Gmail API transport error: '.$e->getMessage(),
                0,
                $e
            );
        }
    }

    private function getAccessToken(): string
    {
        if ($this->clientId === '' || $this->clientSecret === '' || $this->refreshToken === '') {
            throw new TransportException('Konfigurasi Gmail API belum lengkap.');
        }

        $tokenResponse = Http::asForm()
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(20)
            ->post('https://oauth2.googleapis.com/token', [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $this->refreshToken,
                'grant_type' => 'refresh_token',
            ]);

        if (! $tokenResponse->successful()) {
            $error = $this->responseError($tokenResponse->json('error'));
            $errorDescription = $this->responseError($tokenResponse->json('error_description'));

            Log::error('Gagal mendapatkan Gmail API access token.', [
                'http_status' => $tokenResponse->status(),
                'oauth_error' => $error,
                'oauth_error_description' => $errorDescription,
            ]);

            if ($error === 'invalid_grant') {
                throw new TransportException(
                    'Gmail OAuth refresh token sudah expired atau revoked. '
                    .'GOOGLE_GMAIL_REFRESH_TOKEN sudah tidak dapat digunakan. '
                    .'Buat refresh token OAuth Google baru menggunakan OAuth Client ID yang sama, kemudian update konfigurasi server.'
                );
            }

            throw new TransportException(
                'Gagal mendapatkan Gmail access token. HTTP '.$tokenResponse->status()
                .($error !== '' ? ' ('.$error.')' : '')
            );
        }

        $accessToken = (string) $tokenResponse->json('access_token');

        if ($accessToken === '') {
            throw new TransportException('Google tidak mengembalikan Gmail access token.');
        }

        return $accessToken;
    }

    private function responseError(mixed $error): string
    {
        if (is_string($error)) {
            return $error;
        }

        if (is_array($error) && is_string($error['message'] ?? null)) {
            return $error['message'];
        }

        return '';
    }

    public function __toString(): string
    {
        return 'gmail-api';
    }
}
