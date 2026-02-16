<?php

namespace App\Mail;

use App\Tenancy\Models\TenantRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantPaymentSuccess extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public TenantRegistration $registration)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pembayaran Tenant Berhasil Diterima',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tenant-payment-success',
        );
    }
}
