<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\VerificationDelivery;
use App\Services\CookieSessionRevocation;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function register(Request $request, VerificationDelivery $delivery): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        $request->session()->regenerate();
        $request->session()->put('pending_verification_id', $user->id);
        if (! $delivery->send($user)) {
            return redirect()->route('verification.notice')->withErrors([
                'email' => 'Akun tersimpan, tetapi email verifikasi belum terkirim. Silakan coba kirim ulang.',
            ]);
        }

        return redirect()->route('verification.notice');
    }

    public function login(Request $request, CookieSessionRevocation $sessions): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($data + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        if (! $request->user()->hasVerifiedEmail()) {
            $id = $request->user()->id;
            Auth::logout();
            $request->session()->regenerate();
            $request->session()->put('pending_verification_id', $id);

            return redirect()->route('verification.notice');
        }

        $sessions->establish($request, $request->user());

        return redirect()->intended(route('unggah'));
    }

    public function verify(Request $request, string $id, string $hash): View
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }
        $request->session()->forget('pending_verification_id');
        if (Auth::id() === $user->id) {
            Auth::logout();
            $request->session()->regenerate();
        }

        return view('autentikasi.verifikasi-berhasil');
    }

    public function resend(Request $request, VerificationDelivery $delivery): RedirectResponse
    {
        $user = User::find($request->session()->get('pending_verification_id'));
        if (! $user || $user->hasVerifiedEmail()) {
            return redirect()->route('masuk');
        }
        if (! $delivery->send($user)) {
            return back()->withErrors(['email' => 'Email verifikasi belum terkirim. Silakan coba lagi atau hubungi pengelola EVL.']);
        }

        return back()->with('status', 'Tautan verifikasi baru telah dikirim.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('unggah');
    }
}
