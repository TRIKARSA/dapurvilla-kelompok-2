<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountSignIn;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

class GoogleAuthController
{
    public function redirect()
    {
        request()->session()->put('google_auth_intent', 'customer');

        if (!config('services.google.client_id') || !config('services.google.client_secret') || !config('services.google.redirect')) {
            return redirect()->route('login')->withErrors(['google' => 'Login Google belum dikonfigurasi.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function adminRedirect()
    {
        request()->session()->put('google_auth_intent', 'admin');

        if (!config('services.google.client_id') || !config('services.google.client_secret') || !config('services.google.redirect')) {
            return redirect()->route('login')->withErrors(['google' => 'Login Google belum dikonfigurasi.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(AccountSignIn $signIn)
    {
        $intent = request()->session()->pull('google_auth_intent', 'customer');
        $failureRoute = route('login');

        try {
            $google = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return redirect($failureRoute)->withErrors(['google' => 'Sesi verifikasi Google kedaluwarsa. Silakan coba lagi.']);
        } catch (Throwable) {
            return redirect($failureRoute)->withErrors(['google' => 'Login Google gagal atau dibatalkan. Silakan coba lagi.']);
        }

        if (!$google->getId() || !$google->getEmail()) {
            return redirect($failureRoute)->withErrors(['google' => 'Google tidak memberikan identitas yang diperlukan.']);
        }

        $user = User::where('google_id', (string) $google->getId())->first();
        if ($intent === 'admin') {
            if (!$user || !$user->is_admin) {
                return redirect()->route('login')->withErrors(['google' => 'Akun Google ini belum ditautkan ke akun administrator.']);
            }

            return $signIn->start(request(), $user, true);
        }

        if (!$user) {
            if (User::whereRaw('lower(email) = ?', [mb_strtolower($google->getEmail())])->exists()) {
                return redirect()->route('login')->withErrors(['google' => 'Email ini sudah memiliki akun. Masuk dengan metode akun tersebut terlebih dahulu.']);
            }

            $user = User::create([
                'name' => mb_substr(trim((string) ($google->getName() ?: $google->getNickname() ?: 'Pelanggan')), 0, 120),
                'email' => mb_strtolower($google->getEmail()),
                'password' => Hash::make(Str::random(64)),
                'google_id' => (string) $google->getId(),
            ]);
        }

        if ($google->getAvatar()) {
            $user->forceFill(['google_avatar' => $google->getAvatar()])->save();
        }

        return $signIn->start(request(), $user, true);
    }
}
