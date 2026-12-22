<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\PasswordResetOtp;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class PasswordResetOtpService
{
    public bool $lastDeliveryFailed = false;

    public function send(string $email): bool
    {
        $this->lastDeliveryFailed = false;
        $normalizedEmail = Str::lower(trim($email));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = now();

        $recipientEmail = DB::transaction(function () use ($normalizedEmail, $code, $now): ?string {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                ->lockForUpdate()
                ->first();

            if ($user === null) {
                return null;
            }

            $existing = DB::table('password_reset_tokens')
                ->where('email', $normalizedEmail)
                ->lockForUpdate()
                ->first();

            if (
                $existing !== null
                && $existing->resend_available_at !== null
                && now()->isBefore($existing->resend_available_at)
            ) {
                return null;
            }

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $normalizedEmail],
                [
                    'token' => Hash::make($code),
                    'expires_at' => $now->copy()
                        ->addMinutes((int) config('empirise.email_verification_otp.expiry_minutes', 10))
                        ->toDateTimeString(),
                    'resend_available_at' => $now->copy()
                        ->addSeconds((int) config('empirise.email_verification_otp.resend_seconds', 60))
                        ->toDateTimeString(),
                    'attempts' => 0,
                    'created_at' => $now->toDateTimeString(),
                ],
            );

            return $user->email;
        });

        if ($recipientEmail === null) {
            return false;
        }

        try {
            Mail::to($recipientEmail)->send(new PasswordResetOtp($code));
        } catch (Throwable $exception) {
            $this->lastDeliveryFailed = true;

            DB::table('password_reset_tokens')
                ->where('email', $normalizedEmail)
                ->update(['resend_available_at' => now()->toDateTimeString()]);

            $mailer = (string) config('mail.default');
            Log::error('Gagal mengirim email OTP reset kata sandi.', [
                'email_domain' => Str::after($recipientEmail, '@'),
                'mailer' => $mailer,
                'host' => config("mail.mailers.{$mailer}.host"),
                'port' => config("mail.mailers.{$mailer}.port"),
                'from' => config('mail.from.address'),
                'exception' => $exception::class,
                'error' => $exception->getMessage(),
            ]);
        }

        return true;
    }

    public function reset(string $email, string $code, string $newPassword): bool
    {
        $normalizedEmail = Str::lower(trim($email));

        return DB::transaction(function () use ($normalizedEmail, $code, $newPassword): bool {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                ->lockForUpdate()
                ->first();

            $record = DB::table('password_reset_tokens')
                ->where('email', $normalizedEmail)
                ->lockForUpdate()
                ->first();

            if (
                $user === null
                || $record === null
                || $record->expires_at === null
                || now()->isAfter($record->expires_at)
                || $record->attempts >= (int) config('empirise.email_verification_otp.max_attempts', 5)
            ) {
                return false;
            }

            if (! Hash::check($code, $record->token)) {
                DB::table('password_reset_tokens')
                    ->where('email', $normalizedEmail)
                    ->increment('attempts');

                return false;
            }

            $user->forceFill([
                'password' => $newPassword,
            ])->setRememberToken(Str::random(60));
            $user->save();

            DB::table('password_reset_tokens')->where('email', $normalizedEmail)->delete();
            event(new PasswordReset($user));

            return true;
        });
    }
}
