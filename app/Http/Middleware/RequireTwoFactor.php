<?php

namespace App\Http\Middleware;

use App\Services\AccountSignIn;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RequireTwoFactor
{
    public function handle(Request $request, Closure $next, string $guard = 'web')
    {
        $user = Auth::guard($guard)->user();
        if (!$user?->two_factor_secret) return $next($request);

        $proof = $request->session()->get('two_factor_verified');
        if ($proof === app(AccountSignIn::class)->sessionProof($user)) {
            return $next($request);
        }

        Auth::guard($guard)->logout();
        $request->session()->regenerate(true);

        return redirect()->route('login')->with('message', 'Masuk kembali untuk verifikasi dua faktor.');
    }
}
