<?php

namespace App\Http\Controllers;

use App\Models\{Order, Payment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CustomerPaymentController
{
    public function index(Request $request)
    {
        $gatewaySupported = Payment::supportsGateway();
        $midtransEnabled = $gatewaySupported && filled(config('services.midtrans.server_key'));
        $orders = $request->user()->orders()
            ->withSum(['payments as verified_paid' => fn ($query) => $query->whereNotNull('verified_at')], 'amount')
            ->where('status', '!=', 'cancelled');
        if ($gatewaySupported) {
            $orders->withExists(['payments as gateway_pending' => fn ($query) => $query->where('gateway_status', 'pending')]);
        }
        $orders = $orders->latest('id')->paginate(15);
        $payments = Payment::whereHas('order', fn ($q) => $q->where('user_id', $request->user()->id))->with('order')->latest('id')->paginate(15, ['*'], 'payments_page');
        $billOrders = $request->user()->orders()->withSum(['payments as verified_paid' => fn ($q) => $q->whereNotNull('verified_at')], 'amount')->whereNotIn('status', ['cancelled'])->whereNotIn('payment_status', ['refunded'])->get();
        $totalBilled = $billOrders->sum(fn (Order $order) => (int) ($order->total ?? 0));
        $remaining = $billOrders->sum(fn (Order $order) => $order->total ? max(0, (int) $order->total - (int) ($order->verified_paid ?? 0)) : 0);
        $verified = Payment::whereHas('order', fn ($q) => $q->where('user_id', $request->user()->id))->whereNotNull('verified_at')->sum('amount');

        return view('customer.payments.index', compact('orders', 'payments', 'remaining', 'verified', 'totalBilled', 'midtransEnabled'));
    }

    public function store(Request $request, Order $order)
    {
        Gate::authorize('submit', [Payment::class, $order]);
        if (!$order->total || in_array($order->payment_status, ['paid', 'refunded'], true)) {
            throw ValidationException::withMessages(['amount' => 'Pembayaran belum tersedia atau tagihan sudah ditutup.']);
        }
        $data = $request->validate([
            'amount' => 'required|integer|min:1|max:10000000000000',
            'reference' => ['required', 'string', 'max:120', 'not_regex:/^DV-/i', 'unique:payments,reference'],
            'method' => 'required|string|max:80',
            'evidence' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
        ]);
        $path = $request->file('evidence')->store('payment-evidence', 'local');
        abort_if(!$path, 500, 'Bukti pembayaran gagal disimpan.');
        try {
            DB::transaction(function () use ($order, $data, $path) {
                $order = Order::lockForUpdate()->findOrFail($order->id);
                $paid = $order->payments()->whereNotNull('verified_at')->sum('amount');
                if (!$order->total || $order->status === 'cancelled' || $order->payment_status === 'refunded'
                    || $data['amount'] > $order->total - $paid) {
                    throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa tagihan atau tagihan sudah ditutup.']);
                }
                if (Payment::supportsGateway() && $order->payments()->where('gateway_status', 'pending')->exists()) {
                    throw ValidationException::withMessages(['amount' => 'Periksa status Midtrans sebelum mengirim bukti transfer.']);
                }
                $order->payments()->create([
                    'amount' => $data['amount'], 'reference' => $data['reference'],
                    'method' => $data['method'], 'evidence_path' => $path,
                ]);
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }
        return back()->with('message', 'Bukti pembayaran terkirim dan menunggu verifikasi admin.');
    }

    public function evidence(Payment $payment)
    {
        abort_unless(auth()->user()?->is_admin, 403);
        abort_unless($payment->evidence_path && Storage::disk('local')->exists($payment->evidence_path), 404);
        return Storage::disk('local')->response($payment->evidence_path, 'bukti-pembayaran-'.$payment->id);
    }
}
