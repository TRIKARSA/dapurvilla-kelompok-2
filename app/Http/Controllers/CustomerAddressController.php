<?php

namespace App\Http\Controllers;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CustomerAddressController
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', CustomerAddress::class);
        $addresses = $request->user()->addresses()->orderByDesc('is_primary')->orderBy('id')->get();
        return view('customer.addresses.index', compact('addresses'));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', CustomerAddress::class);
        $data = $this->validated($request);
        return DB::transaction(function () use ($request, $data) {
            User::lockForUpdate()->findOrFail($request->user()->id);
            $primary = $request->boolean('is_primary') || !$request->user()->addresses()->exists();
            if ($primary) $request->user()->addresses()->where('is_primary', true)->update(['is_primary' => false]);
            $address = $request->user()->addresses()->create($data + ['is_primary' => $primary]);
            if ($primary) $this->syncPrimary($request->user(), $address);
            return back()->with('message', 'Alamat berhasil ditambahkan.');
        });
    }

    public function update(Request $request, CustomerAddress $address)
    {
        Gate::authorize('update', $address);
        $data = $this->validated($request);
        return DB::transaction(function () use ($request, $address, $data) {
            User::lockForUpdate()->findOrFail($request->user()->id);
            $address = $request->user()->addresses()->findOrFail($address->id);
            $makePrimary = $request->boolean('is_primary') || $address->is_primary;
            if ($makePrimary) $request->user()->addresses()->where('is_primary', true)->where('id', '<>', $address->id)->update(['is_primary' => false]);
            $address->update($data + ['is_primary' => $makePrimary]);
            if ($makePrimary) $this->syncPrimary($request->user(), $address);
            return back()->with('message', 'Alamat berhasil diperbarui.');
        });
    }

    public function destroy(Request $request, CustomerAddress $address)
    {
        Gate::authorize('delete', $address);
        return DB::transaction(function () use ($request, $address) {
            User::lockForUpdate()->findOrFail($request->user()->id);
            $address = $request->user()->addresses()->findOrFail($address->id);
            $wasPrimary = $address->is_primary;
            $address->delete();
            if ($wasPrimary) {
                $next = $request->user()->addresses()->oldest('id')->first();
                if ($next) {
                    $next->update(['is_primary' => true]);
                    $this->syncPrimary($request->user(), $next);
                } else {
                    $request->user()->forceFill(['primary_address' => null])->save();
                }
            }
            return back()->with('message', 'Alamat berhasil dihapus.');
        });
    }

    public function primary(Request $request, CustomerAddress $address)
    {
        Gate::authorize('update', $address);
        return DB::transaction(function () use ($request, $address) {
            User::lockForUpdate()->findOrFail($request->user()->id);
            $address = $request->user()->addresses()->findOrFail($address->id);
            $request->user()->addresses()->where('is_primary', true)->update(['is_primary' => false]);
            $address->update(['is_primary' => true]);
            $this->syncPrimary($request->user(), $address);
            return back()->with('message', 'Alamat utama berhasil diubah.');
        });
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'recipient_name' => 'required|string|max:120',
            'recipient_phone' => 'required|string|max:40',
            'label' => 'required|string|max:80',
            'address' => 'required|string|max:700',
            'maps_url' => 'nullable|url|max:2048',
            'delivery_instructions' => 'nullable|string|max:1000',
        ]);
    }

    private function syncPrimary($user, CustomerAddress $address): void
    {
        $user->forceFill(['primary_address' => $address->address])->save();
    }
}
