<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CustomerOrderController
{
    public function index()
    {
        return view('customer.orders.index');
    }

    public function show(Request $request, Order $order)
    {
        Gate::authorize('view', $order);
        return app(OrderController::class)->show($request, $order);
    }

    public function repeat(Request $request, Order $order)
    {
        Gate::authorize('view', $order);
        abort_if(!$request->user()->hasCompleteCustomerProfile(), 403, 'Lengkapi profil sebelum memesan kembali.');
        $new = Order::create([
            'user_id' => $request->user()->id,
            'item' => $order->item,
            'quantity' => $order->quantity,
            'fulfillment' => $order->fulfillment,
            'address' => $order->address,
            'delivery_recipient_name' => $order->delivery_recipient_name,
            'delivery_phone' => $order->delivery_phone,
            'delivery_instructions' => $order->delivery_instructions,
            'delivery_maps_url' => $order->delivery_maps_url,
            'customer_notes' => $order->customer_notes,
        ]);
        return redirect()->route('customer.orders.show', $new)->with('message', 'Pesanan ulang dibuat. Admin akan mengonfirmasi harga terbaru.');
    }
}
