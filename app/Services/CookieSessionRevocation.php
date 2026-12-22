<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CookieSessionRevocation
{
    public function establish(Request $request, User $user): void
    {
        if (config('session.driver') !== 'cookie') {
            return;
        }

        if (! $user->getRememberToken()) {
            User::whereKey($user->id)->where(fn ($query) => $query->whereNull('remember_token')->orWhere('remember_token', ''))
                ->update(['remember_token' => Str::random(60)]);
            $user->refresh();
        }
        $request->session()->put('account_session_hash', hash('sha256', $user->getRememberToken()));
    }

    public function valid(Request $request, User $user): bool
    {
        if (config('session.driver') !== 'cookie') {
            return true;
        }
        $token = $user->getRememberToken();
        $stored = $request->session()->get('account_session_hash');

        return is_string($token) && $token !== '' && is_string($stored)
            && hash_equals(hash('sha256', $token), $stored);
    }
}
