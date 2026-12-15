<x-customer.layout active="payments">
    <x-slot:title>Pembayaran</x-slot:title>
    @php
        $money = fn ($value) => 'Rp '.number_format($value, 0, ',', '.');
    @endphp

    <header class="customer-page-heading">
        <div><h1>Pembayaran</h1><p>{{ $midtransEnabled ? 'Pilih tagihan untuk bayar lewat Midtrans atau unggah bukti transfer.' : 'Pilih tagihan untuk mengunggah bukti transfer.' }}</p></div>
        <a class="secondary-button" href="{{ route('customer.documents.index') }}">Dokumen transaksi</a>
    </header>

    <div class="mb-5 grid gap-3 rounded-xl border border-brand-border bg-brand-paper p-4 tabular-nums sm:grid-cols-3 sm:p-5">
        <div><p class="text-stone-600">Total tagihan aktif</p><strong class="break-words text-lg text-brand-dark">{{ $money($totalBilled) }}</strong></div>
        <div><p class="text-stone-600">Pembayaran terverifikasi</p><strong class="break-words text-lg text-brand-dark">{{ $money($verified) }}</strong></div>
        <div class="rounded-lg bg-[#edf1e6] px-3 py-2 sm:-my-2"><p class="text-stone-600">Sisa pembayaran</p><strong class="break-words text-lg text-brand-dark">{{ $money($remaining) }}</strong></div>
    </div>

    <section class="customer-panel">
        <h2>Metode pembayaran</h2>
        <dl class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-lg border border-brand-border p-3">
                <dt class="font-semibold text-brand-dark">Midtrans Sandbox</dt>
                <dd class="mt-1 text-sm text-stone-700">{{ $midtransEnabled ? 'Bayar sisa tagihan di halaman Midtrans. Status diperbarui otomatis setelah pembayaran terkonfirmasi.' : 'Belum aktif. Hubungi admin untuk mengaktifkan pembayaran Midtrans.' }}</dd>
            </div>
            <div class="rounded-lg border border-brand-border p-3">
                <dt class="font-semibold text-brand-dark">Transfer manual</dt>
                <dd class="mt-1 text-sm text-stone-700">Unggah bukti setelah transfer. Pembayaran sebagian dan pelunasan diperiksa oleh admin.</dd>
            </div>
        </dl>
    </section>

    <section class="customer-panel">
        <h2>Tagihan pesanan</h2>
        @forelse($orders as $order)
            @php
                $paid = (int) ($order->verified_paid ?? 0);
                $balance = max(0, (int) $order->total - $paid);
                $payable = $order->public_id && $balance > 0 && $order->payment_status !== 'refunded';
            @endphp
            <article class="border-t border-brand-border py-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <h3 class="m-0 break-words font-sans text-base font-bold">{{ $order->item }}</h3>
                        @if($order->public_id)<p class="mt-1 break-all text-xs text-stone-600">{{ $order->public_id }}</p>@endif
                    </div>
                    <span class="pill">{{ App\Services\Store::PAYMENTS[$order->payment_status] }}</span>
                </div>
                @if($order->total !== null)
                    <p class="mt-2 text-stone-700">Total {{ $money($order->total) }} · <strong>{{ $order->payment_status === 'refunded' ? 'Dana dikembalikan' : 'Sisa '.$money($balance) }}</strong></p>
                @else
                    <p class="mt-2 text-stone-700">Tagihan tersedia setelah admin mengonfirmasi harga.</p>
                @endif

                @if($payable)
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if($midtransEnabled)
                            <form method="post" action="{{ route('customer.midtrans.start', $order) }}">
                                @csrf
                                <button class="green-button" type="submit">{{ $order->gateway_pending ? 'Lanjutkan Midtrans' : 'Bayar lewat Midtrans' }}</button>
                            </form>
                        @else
                            <button type="button" disabled class="min-h-11 rounded-md border border-brand-border bg-stone-100 px-3 font-semibold text-stone-700">Midtrans belum aktif</button>
                        @endif
                        @if($order->gateway_pending)
                            <form method="post" action="{{ route('customer.midtrans.refresh', $order) }}">
                                @csrf
                                <button class="secondary-button" type="submit">Periksa status Midtrans</button>
                            </form>
                        @endif
                    </div>

                    @unless($order->gateway_pending)
                        <details class="mt-3 rounded-lg border border-brand-border px-3" @if($errors->hasAny(['amount','method','reference','evidence']) && old('transfer_order') === $order->public_id) open @endif>
                            <summary class="min-h-11 cursor-pointer py-3 font-semibold text-brand-dark">Unggah bukti transfer manual</summary>
                            @if(config('store.payment_methods'))<p class="mb-2 text-sm text-stone-700">Metode transfer {{ implode(', ',config('store.payment_methods')) }}.</p>@endif
                            <form class="pb-3" method="post" enctype="multipart/form-data" action="{{ route('customer.orders.payments.store', $order) }}">
                                @csrf
                                <input type="hidden" name="transfer_order" value="{{ $order->public_id }}">
                                <div class="form-two-columns">
                                    <label class="form-field"><span>Nominal (Rp)</span><input type="number" name="amount" min="1" max="{{ $balance }}" required value="{{ old('transfer_order') === $order->public_id ? old('amount') : '' }}"></label>
                                    <label class="form-field"><span>Metode transfer</span><input name="method" maxlength="80" required value="{{ old('transfer_order') === $order->public_id ? old('method') : '' }}"></label>
                                </div>
                                <label class="form-field"><span>Referensi transaksi</span><input name="reference" maxlength="120" required value="{{ old('transfer_order') === $order->public_id ? old('reference') : '' }}"></label>
                                <label class="form-field"><span>Bukti transfer (JPG, PNG, WebP, PDF · maks. 8 MB)</span><input type="file" name="evidence" accept="image/jpeg,image/png,image/webp,application/pdf" required></label>
                                <button class="secondary-button" type="submit">Kirim untuk diverifikasi</button>
                            </form>
                        </details>
                    @else
                        <p class="mt-2 text-sm text-stone-700">Periksa status pembayaran Midtrans sebelum mengirim bukti transfer.</p>
                    @endunless
                @endif
            </article>
        @empty
            <div class="empty-state">Belum ada tagihan. Tagihan tampil setelah harga pesanan dikonfirmasi.</div>
        @endforelse
        <div class="pagination-links">{{ $orders->links() }}</div>
    </section>

    <section class="customer-panel">
        <h2>Riwayat pembayaran</h2>
        @forelse($payments as $payment)
            <article class="grid gap-2 border-t border-brand-border py-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                <div class="min-w-0">
                    <p class="break-words font-semibold">{{ $money($payment->amount) }} · {{ $payment->method }}</p>
                    @if($payment->order->public_id)
                        <a href="{{ route('customer.orders.show', $payment->order) }}" class="break-words text-sm underline">{{ $payment->order->item }}</a>
                    @else
                        <p class="break-words text-sm">{{ $payment->order->item }}</p>
                    @endif
                    <p class="break-all text-sm text-stone-600">{{ $payment->reference }} · {{ $payment->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') }}</p>
                    @if($payment->rejection_reason)<p class="mt-1 text-sm text-[#872a22]">{{ $payment->rejection_reason }}</p>@endif
                </div>
                <div><span class="pill {{ $payment->rejection_reason || $payment->gateway_status === 'closed' ? 'pill-warning' : ($payment->verified_at ? '' : 'pill-neutral') }}">{{ $payment->verified_at ? 'Terverifikasi' : match(true) {
                    $payment->gateway_status === 'closed' => 'Sesi berakhir',
                    $payment->gateway_status === 'pending' => 'Menunggu Midtrans',
                    filled($payment->rejection_reason) => 'Ditolak',
                    default => 'Menunggu verifikasi',
                } }}</span></div>
            </article>
        @empty
            <div class="empty-state">Belum ada transaksi pembayaran.</div>
        @endforelse
        <div class="pagination-links">{{ $payments->links() }}</div>
    </section>
</x-customer.layout>
