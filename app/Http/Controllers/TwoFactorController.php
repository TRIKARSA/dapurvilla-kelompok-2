<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountSignIn;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController
{
    public function adminSettings(Request $request)
    {
        abort_unless($request->user()->is_admin, 403);
        return response()->view('two-factor-settings', [
            'enabled' => filled($request->user()->two_factor_secret),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function enroll(Request $request)
    {
        $user = $request->user();
        abort_if($user->two_factor_secret, 409);
        $request->session()->put('two_factor_enroll_for', $user->id);
        Auth::guard($user->is_admin ? 'admin' : 'web')->logout();
        $request->session()->regenerate(true);

        return redirect()->route('login')->with('message', 'Masuk kembali untuk mengaktifkan verifikasi dua faktor.');
    }

    public function cancel(Request $request)
    {
        $request->session()->forget(['two_factor_pending', 'two_factor_enroll_for']);
        $request->session()->regenerate(true);

        return redirect()->route('login');
    }

    public function show(Request $request)
    {
        $pending = $this->pending($request);
        if (!$pending) {
            return redirect()->route('login')->withErrors(['code' => 'Sesi verifikasi berakhir. Silakan masuk kembali.']);
        }

        $secret = $pending['secret'] ? Crypt::decryptString($pending['secret']) : null;
        $qr = null;
        if ($secret) {
            $user = User::findOrFail($pending['user_id']);
            $label = rawurlencode('Dapur Villa').':'.rawurlencode($user->email);
            $query = http_build_query(['secret' => $secret, 'issuer' => 'Dapur Villa'], '', '&', PHP_QUERY_RFC3986);
            $options = new QROptions(['outputInterface' => QRMarkupSVG::class, 'outputBase64' => true]);
            $qr = (new QRCode($options))->render('otpauth://totp/'.$label.'?'.$query);
        }

        return response()->view('two-factor', compact('secret', 'qr'))->header('Cache-Control', 'private, no-store');
    }

    public function verify(Request $request, Google2FA $totp, AccountSignIn $signIn)
    {
        $pending = $this->pending($request);
        if (!$pending) {
            return redirect()->route('login')->withErrors(['code' => 'Sesi verifikasi berakhir. Silakan masuk kembali.']);
        }

        $data = $request->validate(['code' => 'required|string|max:64']);
        $code = strtolower(trim($data['code']));
        $key = 'two-factor:'.$pending['user_id'].':'.$request->ip();

        $result = RateLimiter::attempt($key, 5, function () use ($pending, $code, $totp) {
            return DB::transaction(function () use ($pending, $code, $totp) {
                $user = User::lockForUpdate()->find($pending['user_id']);
                $setup = $pending['secret'] !== null;
                if (!$user || $user->is_admin !== $pending['admin'] || $setup === filled($user->two_factor_secret)) {
                    return null;
                }

                $recoveryCodes = [];
                if (preg_match('/^[0-9]{6}$/D', $code)) {
                    $secret = $setup ? Crypt::decryptString($pending['secret']) : $user->two_factor_secret;
                    $step = $totp->verifyKeyNewer($secret, $code, $user->two_factor_last_step ?? 0, 1);
                    if ($step === false) return null;
                    $user->two_factor_last_step = $step;
                } elseif (!$setup && preg_match('/^[0-9a-f]{32}$/D', $code)) {
                    $hashes = $user->two_factor_recovery_hashes ?? [];
                    $index = array_search(hash('sha256', $code), $hashes, true);
                    if ($index === false) return null;
                    unset($hashes[$index]);
                    $user->two_factor_recovery_hashes = array_values($hashes);
                } else {
                    return null;
                }

                if ($setup) {
                    $recoveryCodes = array_map(fn () => bin2hex(random_bytes(16)), range(1, 8));
                    $user->two_factor_secret = $secret;
                    $user->two_factor_recovery_hashes = array_map(fn ($value) => hash('sha256', $value), $recoveryCodes);
                }
                $user->save();

                return [$user, $recoveryCodes];
            }) ?? [];
        }, 60);

        if (!$result) {
            throw ValidationException::withMessages(['code' => $result === false
                ? 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.'
                : 'Kode salah, kedaluwarsa, atau sudah digunakan.']);
        }

        RateLimiter::clear($key);
        [$user, $recoveryCodes] = $result;
        $next = $signIn->finish($request, $user, $pending['google'], true);

        if ($recoveryCodes) {
            return response()->view('two-factor-recovery', [
                'codes' => $recoveryCodes, 'nextUrl' => $next->getTargetUrl(),
            ])->header('Cache-Control', 'private, no-store');
        }

        return $next;
    }

    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get('two_factor_pending');
        if ($pending && $pending['expires'] > now()->timestamp) return $pending;

        $request->session()->forget('two_factor_pending');
        return null;
    }
}
