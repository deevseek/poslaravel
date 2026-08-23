<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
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
            if ($this->clientId === '' || $this->clientSecret === '' || $this->refreshToken === '') {
                throw new TransportException(
                    'Konfigurasi Gmail API belum lengkap.'
                );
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
                throw new TransportException(
                    'Gagal mendapatkan Gmail access token. HTTP '
                    .$tokenResponse->status().' '.$tokenResponse->body()
                );
            }

            $accessToken = (string) $tokenResponse->json('access_token');

            if ($accessToken === '') {
                throw new TransportException(
                    'Google tidak mengembalikan Gmail access token.'
                );
            }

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
                throw new TransportException(
                    'Gagal mengirim email melalui Gmail API. HTTP '
                    .$sendResponse->status().' '.$sendResponse->body()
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

    public function __toString(): string
    {
        return 'gmail-api';
    }
}
