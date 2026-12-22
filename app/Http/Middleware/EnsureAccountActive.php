<?php

namespace App\Http\Middleware;

use Closure;
use App\Services\CookieSessionRevocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    public function __construct(private CookieSessionRevocation $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && Auth::viaRemember() && config('session.driver') === 'cookie') {
            $this->sessions->establish($request, $request->user());
        }
        if ($request->user() && ! $this->sessions->valid($request, $request->user())) {
            // A stale encrypted cookie must not restore a revoked login.
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('masuk');
        }
        if ($request->user() && ! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('masuk')->withErrors(['email' => 'Akses akun dinonaktifkan. Hubungi admin EVL.']);
        }

        return $next($request);
    }
}
