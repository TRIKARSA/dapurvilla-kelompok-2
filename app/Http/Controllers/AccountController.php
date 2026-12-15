<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Services\AccountSignIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AccountController
{
    public function register(Request $request)
    {
        $request->merge(['email'=>strtolower((string)$request->input('email'))]);
        $data = $request->validate(['name'=>'required|string|max:120','email'=>'required|email|max:255|unique:users,email','password'=>['required','string','min:12','confirmed', function ($attribute, $value, $fail) {
            if (is_string($value) && strlen($value) > 72) $fail('Kata sandi maksimal 72 byte.');
        }]]);
        Auth::login(User::create($data));
        $request->session()->regenerate();
        return redirect()->route('profile.edit')->with('message', 'Lengkapi data pelanggan sebelum checkout.');
    }

    public function login(Request $request, AccountSignIn $signIn)
    {
        $credentials = $request->validate(['email'=>'required|email','password'=>'required|string']);
        $credentials['email'] = strtolower($credentials['email']);
        $provider = Auth::guard('web')->getProvider();
        $user = $provider->retrieveByCredentials($credentials);
        if (!$user || !$provider->validateCredentials($user, $credentials)) {
            // Match bcrypt work on unknown accounts to reduce email enumeration.
            if (!$user) password_verify($credentials['password'], '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
            throw ValidationException::withMessages(['email'=>'Email atau kata sandi salah.']);
        }
        $provider->rehashPasswordIfRequired($user, $credentials);

        return $signIn->start($request, $user);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
