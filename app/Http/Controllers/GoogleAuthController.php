<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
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
            return redirect('/admin/login')->withErrors(['google' => 'Login Google belum dikonfigurasi.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        $intent = request()->session()->pull('google_auth_intent', 'customer');
        $failureRoute = $intent === 'admin' ? '/admin/login' : route('login');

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
                return redirect('/admin/login')->withErrors(['google' => 'Akun Google ini belum ditautkan ke akun administrator.']);
            }

            Auth::guard('web')->logout();
            Auth::guard('admin')->login($user);
            request()->session()->regenerate();
            request()->session()->forget('url.intended');

            return redirect('/admin');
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

        if ($user->is_admin) {
            Auth::guard('web')->logout();
            Auth::guard('admin')->login($user);
            request()->session()->regenerate();
            request()->session()->forget('url.intended');

            return redirect('/admin');
        }

        Auth::guard('admin')->logout();
        Auth::guard('web')->login($user);
        request()->session()->regenerate();

        if ($user->is_admin) {
            request()->session()->forget('url.intended');
            return redirect('/admin');
        }

        if (!$user->hasCompleteCustomerProfile()) {
            return redirect()->route('profile.edit')->with('message', 'Lengkapi data pelanggan sebelum checkout.');
        }

        if (session()->has('pending_order')) {
            return redirect()->route('dashboard');
        }

        return redirect()->intended(route('dashboard'));
    }
}
