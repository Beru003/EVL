<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class VerificationDelivery
{
    public function send(User $user): bool
    {
        $mailer = config('mail.default');
        $smtp = config('mail.mailers.smtp', []);
        $testing = app()->environment('testing');
        if ((! $testing && in_array($mailer, ['log', 'array', null], true))
            || ($mailer === 'smtp' && (! ($smtp['host'] ?? null)
                || ! ($smtp['username'] ?? null) || ! ($smtp['password'] ?? null)
                || ! filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)))) {
            Log::warning('Verifikasi email belum dikirim. Konfigurasi mailer belum lengkap.', ['mailer' => $mailer]);

            return false;
        }

        try {
            $user->sendEmailVerificationNotification();

            return true;
        } catch (Throwable $exception) {
            $message = strtolower($exception->getMessage());
            $reason = match (true) {
                str_contains($message, '535'), str_contains($message, 'authentication') => 'authentication',
                str_contains($message, 'timed out'), str_contains($message, 'timeout') => 'timeout',
                default => 'transport',
            };
            Log::warning('Pengiriman verifikasi email gagal.', ['reason' => $reason, 'exception_type' => $exception::class]);

            return false;
        }
    }
}
