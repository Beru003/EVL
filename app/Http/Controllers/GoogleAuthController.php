<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CookieSessionRevocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! $this->configured()) {
            return redirect()->route('masuk')->withErrors(['google' => 'Login Google belum dikonfigurasi.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(CookieSessionRevocation $sessions): RedirectResponse
    {
        if (! $this->configured()) {
            return redirect()->route('masuk')->withErrors(['google' => 'Login Google belum dikonfigurasi.']);
        }

        try {
            $google = Socialite::driver('google')->user();
            if (! $google->getId() || ! $google->getEmail() || ! ($google->user['email_verified'] ?? false)) {
                return redirect()->route('masuk')->withErrors(['google' => 'Email Google belum terverifikasi.']);
            }
            $email = Str::lower(trim($google->getEmail()));
            $user = DB::transaction(function () use ($google, $email) {
                $linked = User::where('google_id', $google->getId())->first();
                if ($linked) {
                    return $linked->is_active ? $linked : null;
                }
                $existing = User::where('email', $email)->lockForUpdate()->first();
                if ($existing && (! $existing->is_active || ! $existing->hasVerifiedEmail() || $existing->google_id)) {
                    return null;
                }
                $user = $existing ?? User::create([
                    'name' => Str::limit($google->getName() ?: $email, 255, ''),
                    'email' => $email,
                    'password' => Hash::make(Str::random(64)),
                ]);
                $user->forceFill([
                    'google_id' => $google->getId(),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();

                return $user;
            });
            if (! $user) {
                return redirect()->route('masuk')->withErrors(['google' => 'Masuk dengan kata sandi dan verifikasi email akun terlebih dahulu.']);
            }
            Auth::login($user);
            request()->session()->regenerate();
            $sessions->establish(request(), $user);

            return redirect()->intended(route('unggah'));
        } catch (Throwable $exception) {
            return redirect()->route('masuk')->withErrors(['google' => 'Login Google gagal. Silakan coba lagi.']);
        }
    }

    private function configured(): bool
    {
        return (bool) (config('services.google.client_id') && config('services.google.client_secret') && config('services.google.redirect'));
    }
}
