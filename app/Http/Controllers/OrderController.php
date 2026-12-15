<?php
namespace App\Http\Controllers;

use App\Models\{Order,Payment,Document};
use App\Services\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;

class OrderController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $package = config('pricelist')[$request->string('paket')->toString()] ?? null;
        $requestedItem = $package
            ? implode(' · ', array_filter([$package['category'], implode(', ', $package['items'])]))
            : (['nasi-box'=>'Nasi Box','tumpeng'=>'Tumpeng','snack-box'=>'Snack Box'][$request->string('menu')->toString()] ?? '');
        $customerOrders = Order::where('user_id', $user->id);
        $alerts = $user->notifications()->orderByDesc('id')->limit(30)->get();
        return view('dashboard', [
            'requestedItem' => $requestedItem,
            'pendingOrder' => session('pending_order', []),
            'orderCount' => (clone $customerOrders)->count(),
            'activeOrderCount' => (clone $customerOrders)->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'unreadAlertCount' => $user->unreadNotifications()->count(),
            'orders'=>$customerOrders->latest('id')->paginate(20),
            'alerts' => $alerts,
            'orderReferences' => Order::notificationReferences($user, $alerts),
        ]);
    }

    public function create(Request $request)
    {
        $data = $request->validate([
            'item'=>'required|string|max:240', 'quantity'=>'required|integer|between:1,10000',
            'fulfillment'=>'required|in:pickup,delivery',
            'address'=>['nullable', 'string', 'max:700', Rule::requiredIf(
                fn () => $request->input('fulfillment') === 'delivery' && !$request->filled('address_id')
            )],
            'address_id'=>'nullable|integer', 'scheduled_at'=>'nullable|date|after:now', 'customer_notes'=>'nullable|string|max:2000',
        ]);

        if (!$request->user()) {
            $request->session()->put('pending_order', $data);
            return redirect()->route('login')->with('message', 'Masuk untuk melanjutkan pesanan. Isian pesanan Anda tersimpan.');
        }

        abort_if($request->user()->is_admin, 403);

        if (!$request->user()->hasCompleteCustomerProfile()) {
            $request->session()->put('pending_order', $data);
            return redirect()->route('profile.edit')->with('message', 'Lengkapi nama, nomor telepon, dan alamat utama sebelum checkout.');
        }
        if ($data['fulfillment'] === 'delivery' && !empty($data['address_id'])) {
            $selectedAddress = $request->user()->addresses()->findOrFail($data['address_id']);
            $data['address'] = $selectedAddress->address;
            $data['delivery_recipient_name'] = $selectedAddress->recipient_name;
            $data['delivery_phone'] = $selectedAddress->recipient_phone;
            $data['delivery_instructions'] = $selectedAddress->delivery_instructions;
            $data['delivery_maps_url'] = $selectedAddress->maps_url;
        } elseif ($data['fulfillment'] === 'delivery') {
            $data['delivery_recipient_name'] = $request->user()->name;
            $data['delivery_phone'] = $request->user()->phone;
        }
        unset($data['address_id']);
        if ($data['fulfillment'] === 'pickup') $data['address'] = null;
        if (!Order::supportsPublicIds()) {
            return back()->withErrors(['order' => 'Pemesanan sementara belum tersedia. Coba lagi setelah sistem diperbarui.']);
        }

        $request->session()->forget('pending_order');
        $order = Order::create($data + ['user_id'=>$request->user()->id]);
        return redirect()->route('orders.show',$order);
    }

    public function show(Request $request, Order $order)
    {
        Gate::authorize('view', $order);
        return view('order',[
            'order'=>$order,
            'history'=>DB::table('order_history')->where('order_id',$order->id)->orderBy('id')->get(),
            'documents'=>Document::where('order_id',$order->id)->orderBy('id')->get(),
            'payments'=>Payment::where('order_id',$order->id)->orderBy('id')->get(),
            'refund'=>DB::table('refunds')->where('order_id',$order->id)->first(),
        ]);
    }

    public function receive(Request $request, Order $order, Store $store)
    {
        Gate::authorize('updateCustomerActions', $order);
        $store->move($order,$request->user(),'received');
        return back();
    }

    public function payment(Request $request, Order $order)
    {
        return app(CustomerPaymentController::class)->store($request, $order);
    }

    public function read(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at'=>now()]);
        return back();
    }
}
