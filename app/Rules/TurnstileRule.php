<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TurnstileRule implements ValidationRule
{
    public function __construct(private readonly ?string $ip = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $secret = (string) config('services.turnstile.secret_key');
        if ($secret === '') {
            return;
        }

        if (! is_string($value) || trim($value) === '') {
            $fail('Verifikasi keamanan Cloudflare wajib diselesaikan.');

            return;
        }

        try {
            $response = Http::timeout(5)
                ->asForm()
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $value,
                    'remoteip' => $this->ip,
                ]);

            if (! $response->successful() || $response->json('success') !== true) {
                $fail('Verifikasi keamanan Cloudflare gagal. Silakan coba lagi.');
            }
        } catch (Throwable $e) {
            Log::warning('Cloudflare Turnstile verification failed', ['error' => $e->getMessage()]);
            $fail('Verifikasi keamanan Cloudflare sedang bermasalah. Silakan coba lagi.');
        }
    }
}
