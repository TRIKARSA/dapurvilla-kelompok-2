<x-customer.layout active="orders">
    <x-slot:title>Pesanan {{ $order->public_id }}</x-slot:title>
    <div class="customer-page-heading"><div><h1>Detail pesanan</h1><p class="break-all">UUID {{ $order->public_id }}</p><p>Dibuat {{ $order->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') }}</p></div><a href="{{ route('customer.orders.index') }}">← Kembali ke pesanan</a></div>
    <div class="order-detail-columns"><div>
        <section class="customer-panel"><div class="section-heading"><div><h2>Pelacakan pesanan</h2><p>{{ App\Services\Store::CUSTOMER_STATUSES[$order->status] }}</p></div><span class="pill">{{ App\Services\Store::PAYMENTS[$order->payment_status] }}</span></div>
            <x-customer.order-timeline :order="$order" :history="$history"/>
            @if($order->receiptAvailable() && auth()->id()===$order->user_id)<form method="post" action="{{ route('orders.receive', $order) }}">@csrf<button type="submit" class="green-button">Konfirmasi Pesanan Diterima</button></form>@endif
        </section>
        <section class="customer-panel"><h2>Rincian pesanan</h2><div class="detail-line"><span>Menu</span><strong>{{ $order->item }}</strong></div><div class="detail-line"><span>Jumlah</span><strong>{{ $order->quantity }}</strong></div><div class="detail-line"><span>Harga satuan historis</span><strong>{{ $order->customerPriceLabel($order->unit_price) }}</strong></div>
            @if($order->unit_price !== null)<div class="detail-line"><span>Subtotal</span><strong>Rp {{ number_format($order->unit_price*$order->quantity,0,',','.') }}</strong></div><div class="detail-line"><span>Biaya antar</span><strong>Rp {{ number_format($order->delivery_fee,0,',','.') }}</strong></div><div class="detail-line"><span>Diskon</span><strong>− Rp {{ number_format($order->discount,0,',','.') }}</strong></div><div class="detail-line total-line"><span>Total akhir</span><strong>Rp {{ number_format($order->total,0,',','.') }}</strong></div>@endif
            <div class="detail-line"><span>Jadwal</span><strong>{{ $order->scheduled_at ? $order->scheduled_at->timezone(config('app.timezone'))->format('d M Y, H:i').' WIB' : 'Belum dijadwalkan' }}</strong></div><div class="detail-line"><span>Metode</span><strong>{{ $order->fulfillment==='pickup' ? 'Ambil sendiri' : 'Diantar' }}</strong></div>@if($order->fulfillment==='delivery')<div class="detail-line"><span>Penerima</span><strong>{{ $order->delivery_recipient_name ?? $order->customer->name }} · {{ $order->delivery_phone ?? $order->customer->phone }}</strong></div><div class="detail-line"><span>Alamat pengiriman</span><strong>{{ $order->address }}</strong></div>@if($order->delivery_instructions)<div class="detail-line"><span>Instruksi antar</span><strong>{{ $order->delivery_instructions }}</strong></div>@endif @if($order->delivery_maps_url)<div class="detail-line"><span>Maps</span><strong><a href="{{ $order->delivery_maps_url }}" target="_blank" rel="noopener noreferrer">Petunjuk lokasi ↗</a></strong></div>@endif @endif
            @if($order->customer_notes)<div class="detail-line"><span>Catatan</span><strong>{{ $order->customer_notes }}</strong></div>@endif
        </section>
        <section class="customer-panel"><div class="section-heading"><h2>Riwayat pembayaran</h2><a href="{{ route('customer.payments.index') }}">Halaman pembayaran →</a></div>
            @forelse($payments as $payment)<div class="payment-history-row"><div><strong>Rp {{ number_format($payment->amount,0,',','.') }} · {{ $payment->method }}</strong><small>Referensi {{ $payment->reference }} · {{ $payment->created_at?->timezone(config('app.timezone'))->format('d M Y H:i') }}</small>@if($payment->rejection_reason)<small class="payment-rejected">Ditolak: {{ $payment->rejection_reason }}</small>@endif</div><span class="pill {{ $payment->verified_at?'':'pill-neutral' }}">{{ $payment->verified_at?'Terverifikasi':($payment->rejection_reason?'Ditolak':'Menunggu verifikasi') }}</span></div>@empty<p class="muted">Belum ada pembayaran.</p>@endforelse
            @if($order->status !== 'cancelled' && $order->total && in_array($order->payment_status,['unpaid','partially_paid']))<a class="secondary-button" href="{{ route('customer.payments.index') }}">Lihat pilihan pembayaran</a>@endif
        </section>
    </div><div>
        <section class="customer-panel" aria-labelledby="order-documents-heading">
            <h2 id="order-documents-heading">Dokumen transaksi</h2>
            @if($documents->isEmpty())
                <p class="rounded-lg bg-[#f5f0e6] p-3 text-sm text-[#6d6055]">Faktur tersedia setelah harga dikonfirmasi. Kuitansi tersedia setelah pembayaran diverifikasi.</p>
            @else
                <ul class="mt-3 divide-y divide-brand-border border-t border-brand-border">
                    @foreach($documents as $doc)
                        @php
                            $label = App\Models\Document::LABELS[$doc->kind];
                            $issued = $doc->issued_at->timezone(config('app.timezone'))->locale('id');
                        @endphp
                        <li class="py-4 last:pb-0">
                            <div class="flex items-start gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-[#f1e7d6] text-brand-brown"><x-customer.icon name="receipt"/></span>
                                <div class="min-w-0">
                                    <h3 class="m-0 font-sans text-sm leading-tight font-bold text-brand-dark">{{ $label }}</h3>
                                    <time class="mt-1 block text-xs tabular-nums text-[#6d6055]" datetime="{{ $issued->toIso8601String() }}">{{ $issued->translatedFormat('j M Y, H:i') }} WIB</time>
                                </div>
                            </div>
                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <a class="green-button px-2" href="{{ route('documents.show', [$doc, 'pdf']) }}">Unduh PDF<span class="sr-only"> {{ $label }}</span></a>
                                <a class="secondary-button px-2" href="{{ route('documents.show', [$doc, 'preview']) }}">Pratinjau<span class="sr-only"> {{ $label }}</span></a>
                            </div>
                            <details class="mt-1">
                                <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-[#40583a]">Cetak termal<span class="sr-only"> {{ $label }}</span></summary>
                                <div class="grid grid-cols-2 gap-2">
                                    <a class="secondary-button px-2" href="{{ route('documents.show', [$doc, '58']) }}">58 mm<span class="sr-only"> · {{ $label }}</span></a>
                                    <a class="secondary-button px-2" href="{{ route('documents.show', [$doc, '80']) }}">80 mm<span class="sr-only"> · {{ $label }}</span></a>
                                </div>
                            </details>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        <section class="customer-panel"><h2>Pesan kembali</h2><p class="muted">Pesanan baru akan menunggu konfirmasi harga terbaru dari admin.</p><form action="{{ route('customer.orders.repeat',$order) }}" method="post">@csrf<button class="secondary-button" type="submit">Pesan lagi</button></form></section>
    </div></div>
</x-customer.layout>
