<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request)
    {
        $callbackHost = parse_url((string) config('services.google.redirect'), PHP_URL_HOST);

        // O cookie da sessão OAuth precisa usar o mesmo host do callback do Google.
        if ($callbackHost && strcasecmp($request->getHost(), $callbackHost) !== 0) {
            $callback = parse_url((string) config('services.google.redirect'));
            $origin = ($callback['scheme'] ?? 'https').'://'.$callbackHost;

            if (isset($callback['port'])) {
                $origin .= ':'.$callback['port'];
            }

            return redirect()->away($origin.$request->getRequestUri());
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        $googleUser = Socialite::driver('google')->user();

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user) {
            $user->google_id = $googleUser->getId();
            $user->email_verified_at ??= now();
            $user->save();
        } else {
            $user = User::create([
                'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: 'Cliente',
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password' => Str::random(40),
                'email_verified_at' => now(),
                'role' => 'client',
            ]);
        }

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
