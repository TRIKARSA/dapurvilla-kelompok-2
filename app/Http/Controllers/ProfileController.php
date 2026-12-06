<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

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
        $user->update(['name' => $data['name'], 'phone' => $data['phone']]);
        if (filled($data['primary_address'] ?? null)) {
            $address = $user->addresses()->where('is_primary', true)->first();
            $attributes = ['recipient_name' => $data['name'], 'recipient_phone' => $data['phone'], 'label' => 'Utama', 'address' => $data['primary_address'], 'is_primary' => true];
            if ($address) $address->update($attributes);
            else $address = $user->addresses()->create($attributes);
            $user->forceFill(['primary_address' => $address->address])->save();
        }

        return redirect()->intended(route('dashboard'))->with('message', 'Profil pelanggan berhasil disimpan.');
    }
}
