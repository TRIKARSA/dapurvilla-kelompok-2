<?php

namespace App\Http\Controllers;

use App\Models\{Order, Payment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CustomerPaymentController
{
    public function index(Request $request)
    {
        $orders = $request->user()->orders()->withSum(['payments as verified_paid' => fn ($q) => $q->whereNotNull('verified_at')], 'amount')->whereNotIn('status', ['cancelled'])->latest('id')->paginate(15);
        $payments = Payment::whereHas('order', fn ($q) => $q->where('user_id', $request->user()->id))->with('order')->latest('id')->paginate(15, ['*'], 'payments_page');
        $billOrders = $request->user()->orders()->withSum(['payments as verified_paid' => fn ($q) => $q->whereNotNull('verified_at')], 'amount')->whereNotIn('status', ['cancelled'])->whereNotIn('payment_status', ['refunded'])->get();
        $totalBilled = $billOrders->sum(fn (Order $order) => (int) ($order->total ?? 0));
        $remaining = $billOrders->sum(fn (Order $order) => $order->total ? max(0, (int) $order->total - (int) ($order->verified_paid ?? 0)) : 0);
        $verified = Payment::whereHas('order', fn ($q) => $q->where('user_id', $request->user()->id))->whereNotNull('verified_at')->sum('amount');

        return view('customer.payments.index', compact('orders', 'payments', 'remaining', 'verified', 'totalBilled'));
    }

    public function store(Request $request, Order $order)
    {
        Gate::authorize('submit', [Payment::class, $order]);
        if (!$order->total || in_array($order->payment_status, ['paid', 'refunded'], true)) {
            throw ValidationException::withMessages(['amount' => 'Pembayaran belum tersedia atau tagihan sudah ditutup.']);
        }
        $data = $request->validate([
            'amount' => 'required|integer|min:1|max:10000000000000',
            'reference' => 'required|string|max:120|unique:payments,reference',
            'method' => 'required|string|max:80',
            'evidence' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
        ]);
        $paid = $order->payments()->whereNotNull('verified_at')->sum('amount');
        if ($data['amount'] > $order->total - $paid) {
            throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa tagihan.']);
        }
        $path = $request->file('evidence')->store('payment-evidence', 'local');
        Payment::create([
            'order_id' => $order->id,
            'amount' => $data['amount'],
            'method' => $data['method'],
            'reference' => $data['reference'],
            'evidence_path' => $path,
        ]);
        return back()->with('message', 'Bukti pembayaran terkirim dan menunggu verifikasi admin.');
    }

    public function evidence(Payment $payment)
    {
        abort_unless(auth()->user()?->is_admin, 403);
        abort_unless($payment->evidence_path && Storage::disk('local')->exists($payment->evidence_path), 404);
        return Storage::disk('local')->response($payment->evidence_path, 'bukti-pembayaran-'.$payment->id);
    }
}
