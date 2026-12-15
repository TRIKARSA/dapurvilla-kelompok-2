<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerCartController
{
    public function index(Request $request)
    {
        return view('customer.cart.index', [
            'cart' => $request->session()->get('shopping_cart', []),
            'addresses' => $request->user()->addresses()->orderByDesc('is_primary')->get(),
        ]);
    }

    public function add(Request $request)
    {
        $catalog = Menu::catalog();
        $data = $request->validate([
            'package' => ['required', 'string', Rule::in(array_keys($catalog))],
            'quantity' => 'required|integer|between:1,10000',
            'continue_to_cart' => 'sometimes|accepted',
        ]);
        $package = $catalog[$data['package']];
        $cart = $request->session()->get('shopping_cart', []);
        $cart[$data['package']] = [
            'item' => Menu::orderLabel($package['category'], $package['items'], $package['name']),
            'quantity' => min(10000, (int) ($cart[$data['package']]['quantity'] ?? 0) + $data['quantity']),
        ];
        $request->session()->put('shopping_cart', $cart);
        $redirect = isset($data['continue_to_cart']) ? redirect()->route('customer.cart.index') : back();

        return $redirect->with('message', 'Menu ditambahkan ke keranjang.');
    }

    public function update(Request $request, string $key)
    {
        abort_unless(array_key_exists($key, Menu::catalog()), 404);
        $data = $request->validate(['quantity' => 'required|integer|between:1,10000']);
        $cart = $request->session()->get('shopping_cart', []);
        abort_unless(isset($cart[$key]), 404);
        $cart[$key]['quantity'] = $data['quantity'];
        $request->session()->put('shopping_cart', $cart);
        return back()->with('message', 'Jumlah menu diperbarui.');
    }

    public function remove(Request $request, string $key)
    {
        $cart = $request->session()->get('shopping_cart', []);
        unset($cart[$key]);
        $request->session()->put('shopping_cart', $cart);
        return back()->with('message', 'Menu dihapus dari keranjang.');
    }

    public function checkout(Request $request)
    {
        $cart = $request->session()->get('shopping_cart', []);
        abort_if(!$cart, 422, 'Keranjang Anda masih kosong.');
        if (!$request->user()->hasCompleteCustomerProfile()) return redirect()->route('customer.profile.edit')->with('message', 'Lengkapi profil sebelum checkout.');
        $data = $request->validate([
            'fulfillment' => 'required|in:pickup,delivery', 'address_id' => 'nullable|integer',
            'scheduled_at' => 'nullable|date|after:now', 'customer_notes' => 'nullable|string|max:2000',
        ]);
        $address = null;
        $addressDetails = [];
        if ($data['fulfillment'] === 'delivery') {
            if (!empty($data['address_id'])) {
                $selectedAddress = $request->user()->addresses()->findOrFail($data['address_id']);
                $address = $selectedAddress->address;
                $addressDetails = ['delivery_recipient_name'=>$selectedAddress->recipient_name,'delivery_phone'=>$selectedAddress->recipient_phone,
                    'delivery_instructions'=>$selectedAddress->delivery_instructions,'delivery_maps_url'=>$selectedAddress->maps_url];
            } else {
                $address = $request->user()->primary_address;
                $addressDetails = ['delivery_recipient_name'=>$request->user()->name,'delivery_phone'=>$request->user()->phone];
            }
            if (!$address) return redirect()->route('customer.addresses.index')->withErrors(['address_id' => 'Tambahkan alamat pengiriman terlebih dahulu.']);
        }
        if (!Order::supportsPublicIds()) {
            return back()->withErrors(['order' => 'Pemesanan sementara belum tersedia. Coba lagi setelah sistem diperbarui.']);
        }

        $created = DB::transaction(function () use ($request, $cart, $data, $address, $addressDetails) {
            $orders = [];
            foreach ($cart as $line) {
                $orders[] = Order::create([
                    'user_id' => $request->user()->id, 'item' => $line['item'], 'quantity' => $line['quantity'],
                    'fulfillment' => $data['fulfillment'], 'address' => $address,
                    'scheduled_at' => $data['scheduled_at'] ?? null, 'customer_notes' => $data['customer_notes'] ?? null,
                ] + $addressDetails);
            }
            return $orders;
        });
        $request->session()->forget('shopping_cart');
        return redirect()->route('customer.orders.show', $created[0])->with('message', count($created).' pesanan dibuat dan menunggu konfirmasi harga.');
    }
}
