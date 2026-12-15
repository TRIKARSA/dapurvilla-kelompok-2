<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MidtransSandbox
{
    private const SNAP = 'https://app.sandbox.midtrans.com';
    private const API = 'https://api.sandbox.midtrans.com';
    private const MINUTES = 15;

    public function start(Order $order): string
    {
        $payment = DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $payments = $order->payments();
            $pending = (clone $payments)->where('gateway_status', 'pending')->first();
            if ($pending) return $pending;

            $remaining = (int) $order->total - (int) (clone $payments)->whereNotNull('verified_at')->sum('amount');
            if ($remaining < 1 || $order->status === 'cancelled' || $order->payment_status === 'refunded') {
                throw ValidationException::withMessages(['payment' => 'Tidak ada sisa tagihan yang dapat dibayar.']);
            }
            if ((clone $payments)->whereNull('gateway_status')->whereNull('verified_at')->whereNull('rejection_reason')->exists()) {
                throw ValidationException::withMessages(['payment' => 'Bukti transfer masih menunggu keputusan admin.']);
            }

            $payment = new Payment([
                'amount' => $remaining, 'reference' => 'DV-'.Str::ulid(), 'method' => 'Midtrans Sandbox',
            ]);
            $payment->gateway_status = 'pending';
            return $payments->save($payment)->refresh();
        });

        return DB::transaction(function () use ($payment) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->gateway_status !== 'pending' || $payment->created_at->copy()->addMinutes(self::MINUTES)->isPast()) {
                throw ValidationException::withMessages(['payment' => 'Sesi Midtrans berakhir. Periksa status sebelum membuat pembayaran baru.']);
            }
            if ($payment->gateway_url) return $payment->gateway_url;

            try {
                $response = $this->client()->post(self::SNAP.'/snap/v1/transactions', [
                    'transaction_details' => ['order_id' => $payment->reference, 'gross_amount' => (int) $payment->amount],
                    'credit_card' => ['secure' => true],
                    'expiry' => ['start_time' => $payment->created_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                        'unit' => 'minutes', 'duration' => self::MINUTES],
                    'page_expiry' => ['unit' => 'minutes', 'duration' => self::MINUTES],
                    'callbacks' => ['finish' => route('customer.payments.index')],
                ]);
            } catch (ConnectionException) {
                $response = null;
            }

            $url = $response?->json('redirect_url');
            if (!$response?->successful() || !is_string($url) || !str_starts_with($url, self::SNAP.'/')) {
                throw ValidationException::withMessages(['payment' => 'Midtrans Sandbox belum dapat membuka halaman bayar. Coba lagi atau periksa status.']);
            }

            $payment->gateway_url = $url;
            $payment->save();
            return $url;
        });
    }

    public function signed(array $payload): bool
    {
        $key = config('services.midtrans.server_key');
        return filled($key) && hash_equals(
            hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$key),
            $payload['signature_key'],
        );
    }

    public function reconcile(Payment $payment): void
    {
        if ($payment->gateway_status !== 'pending') return;

        $response = $this->client()->get(self::API.'/v2/'.rawurlencode($payment->reference).'/status');
        $statusCode = (string) $response->json('status_code');
        if ($statusCode === '404' || $response->notFound()) {
            // A Snap session can exist before any payment method is selected.
            if (!$payment->created_at->copy()->addMinutes(self::MINUTES + 1)->isPast()) return;
            $state = 'expire';
        } else {
            $response->throw();
            $state = $response->json('transaction_status');
            $amount = (string) $response->json('gross_amount');
            if ($response->json('order_id') !== $payment->reference
                || !preg_match('/^([0-9]{1,14})(?:\.0{1,2})?$/D', $amount, $matches)
                || (int) $matches[1] !== (int) $payment->amount
                || $response->json('currency', 'IDR') !== 'IDR') {
                throw new \RuntimeException('Respons status Midtrans tidak cocok dengan tagihan.');
            }
        }

        $accepted = $state === 'settlement'
            || ($state === 'capture' && $response->json('fraud_status') === 'accept');
        $closed = in_array($state, ['expire', 'cancel', 'deny', 'failure'], true);
        if (!$accepted && !$closed) return;

        DB::transaction(function () use ($payment, $response, $accepted) {
            Order::lockForUpdate()->findOrFail($payment->order_id);
            $locked = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($locked->gateway_status !== 'pending') return;

            if (!$accepted) {
                $locked->gateway_status = 'closed';
                $locked->save();
                return;
            }

            $transactionId = $response->json('transaction_id');
            if (!is_string($transactionId) || $transactionId === '') {
                throw new \RuntimeException('Identitas transaksi Midtrans tidak tersedia.');
            }
            $locked->gateway_transaction_id = $transactionId;
            $locked->save();
            DB::select('SELECT verify_payment(?, NULL)', [$locked->id]);
        });
    }

    private function client(): PendingRequest
    {
        $key = config('services.midtrans.server_key');
        abort_unless(filled($key), 503, 'Midtrans Sandbox belum dikonfigurasi.');

        return Http::withBasicAuth($key, '')->acceptJson()->asJson()->connectTimeout(3)->timeout(10);
    }
}
