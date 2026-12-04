<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailVerificationOtp extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode verifikasi akun Empirise',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.email-verification-otp',
            text: 'emails.text.email-verification-otp',
            with: [
                'expiryMinutes' => config('empirise.email_verification_otp.expiry_minutes'),
            ],
        );
    }
}
