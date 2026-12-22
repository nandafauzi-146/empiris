<?php

namespace App\Services;

use App\Mail\EmailVerificationOtp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class EmailVerificationOtpService
{
    public bool $lastDeliveryFailed = false;

    public function send(User $user, bool $isResend = false): bool
    {
        $this->lastDeliveryFailed = false;
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = now();

        $shouldSend = DB::transaction(function () use ($user, $isResend, $code, $now): bool {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $verification = DB::table('email_verification_otps')
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if (
                $isResend
                && $verification !== null
                && now()->isBefore($verification->resend_available_at)
            ) {
                return false;
            }

            DB::table('email_verification_otps')->updateOrInsert(
                ['user_id' => $user->getKey()],
                [
                    'code_hash' => Hash::make($code),
                    'expires_at' => $now->copy()
                        ->addMinutes((int) config('empirise.email_verification_otp.expiry_minutes'))
                        ->toDateTimeString(),
                    'resend_available_at' => $now->copy()
                        ->addSeconds((int) config('empirise.email_verification_otp.resend_seconds'))
                        ->toDateTimeString(),
                    'attempts' => 0,
                    'created_at' => $now->toDateTimeString(),
                    'updated_at' => $now->toDateTimeString(),
                ],
            );

            return true;
        });

        if (! $shouldSend) {
            return false;
        }

        try {
            Mail::to($user->email)->send(new EmailVerificationOtp($code));
        } catch (Throwable $exception) {
            $this->lastDeliveryFailed = true;

            // Bebaskan jeda kirim ulang agar pengguna dapat mencoba lagi setelah perbaikan mail.
            DB::table('email_verification_otps')
                ->where('user_id', $user->getKey())
                ->update(['resend_available_at' => now()->toDateTimeString()]);

            $mailer = (string) config('mail.default');
            Log::error('Gagal mengirim email OTP verifikasi.', [
                'user_id' => $user->getKey(),
                'email_domain' => Str::after($user->email, '@'),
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

    public function verify(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code): bool {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedUser->hasVerifiedEmail()) {
                return true;
            }

            $verification = DB::table('email_verification_otps')
                ->where('user_id', $lockedUser->getKey())
                ->lockForUpdate()
                ->first();

            if (
                $verification === null
                || now()->isAfter($verification->expires_at)
                || $verification->attempts >= (int) config('empirise.email_verification_otp.max_attempts')
            ) {
                return false;
            }

            if (! Hash::check($code, $verification->code_hash)) {
                DB::table('email_verification_otps')
                    ->where('user_id', $lockedUser->getKey())
                    ->increment('attempts');

                return false;
            }

            $lockedUser->markEmailAsVerified();
            $lockedUser->claimGuestConsultations();
            DB::table('email_verification_otps')->where('user_id', $lockedUser->getKey())->delete();

            return true;
        });
    }
}
