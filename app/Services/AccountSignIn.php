<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use PragmaRX\Google2FA\Google2FA;

class AccountSignIn
{
    public function start(Request $request, User $user, bool $fromGoogle = false): RedirectResponse
    {
        $enrollFor = $request->session()->pull('two_factor_enroll_for');
        $request->session()->forget('two_factor_pending');
        $enroll = !$user->two_factor_secret && $enrollFor === $user->id;

        if (!$enroll && !$user->two_factor_secret) {
            return $this->finish($request, $user, $fromGoogle, false);
        }

        Auth::guard('web')->logout();
        Auth::guard('admin')->logout();
        $request->session()->regenerate(true);
        $request->session()->forget('two_factor_verified');
        $request->session()->put('two_factor_pending', [
            'user_id' => $user->id,
            'admin' => $user->is_admin,
            'google' => $fromGoogle,
            'expires' => now()->addMinutes(5)->timestamp,
            'secret' => $enroll ? Crypt::encryptString(app(Google2FA::class)->generateSecretKey()) : null,
        ]);

        return redirect()->route('two-factor.show');
    }

    public function finish(Request $request, User $user, bool $fromGoogle, bool $verified): RedirectResponse
    {
        $guard = $user->is_admin ? 'admin' : 'web';
        Auth::guard($user->is_admin ? 'web' : 'admin')->logout();
        Auth::guard($guard)->login($user);
        $request->session()->regenerate(true);
        $request->session()->forget(['two_factor_pending', 'two_factor_verified']);

        if ($verified) {
            $request->session()->put('two_factor_verified', $this->sessionProof($user));
        }

        if ($user->is_admin) {
            $request->session()->forget('url.intended');
            return redirect('/admin');
        }

        if (($fromGoogle || $request->session()->has('pending_order')) && !$user->hasCompleteCustomerProfile()) {
            return redirect()->route('profile.edit')->with('message', 'Lengkapi data pelanggan sebelum checkout.');
        }

        if ($fromGoogle && $request->session()->has('pending_order')) {
            return redirect()->route('dashboard');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function sessionProof(User $user): string
    {
        return hash_hmac('sha256', $user->id.':'.$user->two_factor_secret, (string) config('app.key'));
    }
}
