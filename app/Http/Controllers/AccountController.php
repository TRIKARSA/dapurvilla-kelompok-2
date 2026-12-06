<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AccountController
{
    public function register(Request $request)
    {
        $request->merge(['email'=>strtolower((string)$request->input('email'))]);
        $data = $request->validate(['name'=>'required|string|max:120','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:12|max:72|confirmed']);
        Auth::login(User::create($data));
        $request->session()->regenerate();
        return redirect()->route('profile.edit')->with('message', 'Lengkapi data pelanggan sebelum checkout.');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email'=>'required|email','password'=>'required|string']);
        $credentials['email'] = strtolower($credentials['email']);
        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email'=>'Email atau kata sandi salah.']);
        }
        $request->session()->regenerate();
        $user = $request->user();
        if ($user->is_admin) {
            Auth::guard('admin')->login($user);
            Auth::guard('web')->logout();
            $request->session()->regenerate();
            return redirect('/admin');
        }
        Auth::guard('admin')->logout();
        if (session()->has('pending_order')) {
            return redirect()->route($user->hasCompleteCustomerProfile() ? 'dashboard' : 'profile.edit');
        }
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
