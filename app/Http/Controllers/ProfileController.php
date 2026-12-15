<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfileController
{
    public function edit(Request $request)
    {
        return view('customer.profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:40',
            'primary_address' => 'nullable|string|max:700',
        ]);
        $user = $request->user();
        DB::transaction(function () use ($user, $data) {
            $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $user->update(['name' => $data['name'], 'phone' => $data['phone']]);
            if (filled($data['primary_address'] ?? null) && !$user->addresses()->exists()) {
                $address = $user->addresses()->create([
                    'recipient_name' => $data['name'], 'recipient_phone' => $data['phone'],
                    'label' => 'Utama', 'address' => $data['primary_address'], 'is_primary' => true,
                ]);
                $user->forceFill(['primary_address' => $address->address])->save();
            }
        });

        return redirect()->intended(route('dashboard'))->with('message', 'Profil pelanggan berhasil disimpan.');
    }

    public function credentials(Request $request)
    {
        $user = $request->user();
        abort_if($user->google_id, 403);
        $request->merge(['email' => mb_strtolower($request->string('email')->toString())]);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'current_password' => 'required|current_password:web',
            'password' => ['nullable', 'string', 'min:12', 'confirmed', function ($attribute, $value, $fail) {
                if (is_string($value) && strlen($value) > 72) $fail('Kata sandi maksimal 72 byte.');
            }],
        ]);

        $user->email = $data['email'];
        if (filled($data['password'] ?? null)) $user->password = $data['password'];
        $user->save();
        $request->session()->regenerate(true);

        return back()->with('message', 'Informasi masuk akun berhasil diperbarui.');
    }
}
