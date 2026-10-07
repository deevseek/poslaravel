<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use RuntimeException;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_sends_reset_link_for_registered_user(): void
    {
        $this->withoutMiddleware();
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'owner@example.com',
        ]);

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => '  OWNER@example.com  ',
        ]);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_returns_validation_error_instead_of_500_when_mail_delivery_fails(): void
    {
        $this->withoutMiddleware();

        Password::shouldReceive('sendResetLink')
            ->once()
            ->with(['email' => 'owner@example.com'])
            ->andThrow(new RuntimeException('SMTP connection failed'));

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'owner@example.com',
        ]);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHasErrors([
                'email' => 'Tautan reset password belum dapat dikirim. Periksa konfigurasi email aplikasi atau coba lagi beberapa saat.',
            ]);
    }
}
