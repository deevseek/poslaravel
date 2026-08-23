<?php

namespace App\Providers;

use App\Mail\GmailApiTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class GmailApiMailServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        config()->set('mail.mailers.gmail_api', [
            'transport' => 'gmail_api',
        ]);

        Mail::extend('gmail_api', function (array $config = []) {
            return new GmailApiTransport(
                clientId: (string) config('gmail.client_id'),
                clientSecret: (string) config('gmail.client_secret'),
                refreshToken: (string) config('gmail.refresh_token'),
            );
        });
    }
}
