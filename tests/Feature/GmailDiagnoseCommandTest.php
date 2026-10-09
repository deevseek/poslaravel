<?php

namespace Tests\Feature;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class GmailDiagnoseCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mail.default' => 'gmail_api',
            'gmail.client_id' => 'configured-client-id',
            'gmail.client_secret' => 'configured-client-secret',
            'gmail.refresh_token' => 'configured-refresh-token',
            'gmail.address' => 'profesionalservisindo@gmail.com',
        ]);
    }

    public function test_diagnose_reports_valid_refresh_token_without_printing_token(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-access-token',
                'expires_in' => 3599,
                'token_type' => 'Bearer',
            ]),
        ]);

        $output = new BufferedOutput();
        $exitCode = $this->app->make(Kernel::class)->call('gmail:diagnose', [], $output);
        $display = $output->fetch();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('GOOGLE_GMAIL_REFRESH_TOKEN : SET', $display);
        $this->assertStringContainsString('[PASS] OAuth refresh token valid', $display);
        $this->assertStringContainsString('[PASS] Access token berhasil diperoleh', $display);
        $this->assertStringNotContainsString('configured-client-secret', $display);
        $this->assertStringNotContainsString('configured-refresh-token', $display);
        $this->assertStringNotContainsString('fake-access-token', $display);
    }

    public function test_diagnose_reports_invalid_grant_and_fails(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'error' => 'invalid_grant',
                'error_description' => 'Token has been expired or revoked.',
            ], 400),
        ]);

        $this->artisan('gmail:diagnose', ['--send' => 'owner@example.com'])
            ->expectsOutput('[FAIL] GOOGLE_GMAIL_REFRESH_TOKEN tidak valid.')
            ->expectsOutput('invalid_grant')
            ->expectsOutput('Token has been expired or revoked.')
            ->expectsOutput('php artisan gmail:diagnose')
            ->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_diagnose_missing_configuration_fails_without_http_request(): void
    {
        config(['gmail.client_secret' => null]);
        Http::fake();

        $this->artisan('gmail:diagnose')
            ->expectsOutput('GOOGLE_GMAIL_CLIENT_SECRET : MISSING')
            ->expectsOutput('[FAIL] Konfigurasi OAuth Gmail API belum lengkap.')
            ->assertFailed();

        Http::assertNothingSent();
    }
}
