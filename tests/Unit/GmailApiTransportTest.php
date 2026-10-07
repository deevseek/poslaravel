<?php

namespace Tests\Unit;

use App\Mail\GmailApiTransport;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class GmailApiTransportTest extends TestCase
{
    private const CLIENT_SECRET = 'private-client-secret';

    private const REFRESH_TOKEN = 'private-refresh-token';

    private const ACCESS_TOKEN = 'fake-access-token';

    public function test_valid_refresh_token_and_gmail_send_are_successful(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => self::ACCESS_TOKEN,
                'expires_in' => 3599,
                'token_type' => 'Bearer',
            ]),
            'https://gmail.googleapis.com/*' => Http::response(['id' => 'message-id']),
        ]);

        $this->transport()->send($this->message());

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['grant_type'] === 'refresh_token');
        Http::assertSent(fn ($request) => str_contains($request->url(), '/messages/send')
            && $request->hasHeader('Authorization', 'Bearer '.self::ACCESS_TOKEN));
    }

    public function test_revoked_refresh_token_returns_clear_exception_without_exposing_credentials(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'error' => 'invalid_grant',
                'error_description' => 'Token has been expired or revoked.',
            ], 400),
        ]);

        try {
            $this->transport()->send($this->message());
            $this->fail('TransportException tidak dilempar.');
        } catch (TransportException $exception) {
            $this->assertStringContainsString('expired atau revoked', $exception->getMessage());
            $this->assertStringContainsString('GOOGLE_GMAIL_REFRESH_TOKEN', $exception->getMessage());
            $this->assertStringNotContainsString(self::CLIENT_SECRET, $exception->getMessage());
            $this->assertStringNotContainsString(self::REFRESH_TOKEN, $exception->getMessage());
        }
    }

    public function test_missing_oauth_configuration_fails_before_http_request(): void
    {
        Http::fake();

        $transport = new GmailApiTransport('client-id', '', self::REFRESH_TOKEN);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Konfigurasi Gmail API belum lengkap.');

        try {
            $transport->send($this->message());
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_gmail_send_failure_does_not_expose_credentials_or_access_token(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => self::ACCESS_TOKEN,
            ]),
            'https://gmail.googleapis.com/*' => Http::response([
                'error' => [
                    'code' => 403,
                    'message' => 'Gmail API permission denied.',
                ],
            ], 403),
        ]);

        try {
            $this->transport()->send($this->message());
            $this->fail('TransportException tidak dilempar.');
        } catch (TransportException $exception) {
            $message = $exception->getMessage();

            $this->assertStringContainsString('Gagal mengirim email melalui Gmail API', $message);
            $this->assertStringNotContainsString(self::ACCESS_TOKEN, $message);
            $this->assertStringNotContainsString(self::CLIENT_SECRET, $message);
            $this->assertStringNotContainsString(self::REFRESH_TOKEN, $message);
        }
    }

    private function transport(): GmailApiTransport
    {
        return new GmailApiTransport('client-id', self::CLIENT_SECRET, self::REFRESH_TOKEN);
    }

    private function message(): Email
    {
        return (new Email())
            ->from('profesionalservisindo@gmail.com')
            ->to('recipient@example.com')
            ->subject('Gmail API test')
            ->text('Test message');
    }
}
