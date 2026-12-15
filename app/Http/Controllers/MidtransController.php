<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\MidtransSandbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MidtransController
{
    public function start(Order $order, MidtransSandbox $midtrans)
    {
        Gate::authorize('submit', [Payment::class, $order]);
        abort_unless(filled(config('services.midtrans.server_key')) && Payment::supportsGateway(), 503);
        return redirect()->away($midtrans->start($order));
    }

    public function refresh(Order $order, MidtransSandbox $midtrans)
    {
        Gate::authorize('submit', [Payment::class, $order]);
        abort_unless(Payment::supportsGateway(), 503);
        $payment = $order->payments()->where('gateway_status', 'pending')->first();
        if ($payment) {
            try {
                $midtrans->reconcile($payment);
            } catch (\Exception $exception) {
                report($exception);
                return back()->withErrors(['payment' => 'Status Midtrans belum bisa diperiksa. Coba lagi nanti.']);
            }
        }
        return back()->with('message', 'Status pembayaran sudah diperiksa.');
    }

    public function webhook(Request $request, MidtransSandbox $midtrans)
    {
        $payload = $request->validate([
            'order_id' => ['required', 'string', 'regex:/^DV-[0-9A-HJKMNP-TV-Z]{26}$/i'],
            'status_code' => 'required|string|max:5',
            'gross_amount' => 'required|string|max:20',
            'signature_key' => ['required', 'string', 'regex:/^[a-f0-9]{128}$/D'],
        ]);
        abort_unless($midtrans->signed($payload), 403);
        abort_unless(Payment::supportsGateway(), 503);
        $payment = Payment::where('reference', $payload['order_id'])->whereNotNull('gateway_status')->first();
        if ($payment) $midtrans->reconcile($payment);

        return response()->json(['ok' => true]);
    }
}
