<x-customer.layout active="payments">
    <x-slot:title>Pembayaran</x-slot:title>
    <div class="customer-page-heading"><div><h1>Pembayaran</h1><p>Lihat tagihan, catat pembayaran, dan pantau verifikasi.</p></div></div>
    <div class="overview-stats payment-stats"><article class="overview-stat"><span>Total tagihan aktif</span><strong>Rp {{ number_format($totalBilled,0,',','.') }}</strong></article><article class="overview-stat"><span>Pembayaran terverifikasi</span><strong>Rp {{ number_format($verified,0,',','.') }}</strong></article><article class="overview-stat"><span>Sisa pembayaran</span><strong>Rp {{ number_format($remaining,0,',','.') }}</strong></article></div>
    <section class="customer-panel"><h2>Tagihan pesanan</h2>
        <div class="payment-instructions-panel"><strong>Instruksi pembayaran</strong>@if(config('store.payment_methods'))<p>Metode yang tersedia: {{ implode(', ',config('store.payment_methods')) }}.</p>@else<p>Metode dan detail rekening mengikuti instruksi resmi admin. <a href="{{ config('store.whatsapp_url') }}" target="_blank" rel="noopener noreferrer">Minta instruksi pembayaran ke pemilik</a>.</p>@endif</div>
        @forelse($orders as $order)
            @php($paid = (int)($order->verified_paid ?? 0))
            <article class="bill-card"><div class="bill-card-head"><div><strong>Pesanan #{{ $order->id }} · {{ $order->item }}</strong><small>{{ App\Services\Store::PAYMENTS[$order->payment_status] }} · {{ $order->scheduled_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'Belum dijadwalkan' }}</small></div><span class="bill-total">{{ $order->total ? 'Rp '.number_format($order->total,0,',','.') : 'Menunggu harga' }}</span></div>
                @if($order->total)<div class="payment-balance-row"><span>Terverifikasi Rp {{ number_format($paid,0,',','.') }}</span><strong>Sisa Rp {{ number_format(max(0,$order->total-$paid),0,',','.') }}</strong></div><div class="progress-track"><span style="width:{{ min(100,$order->total ? round($paid/$order->total*100) : 0) }}%"></span></div>@endif
                @if($order->total && !in_array($order->payment_status,['paid','refunded']))
                    <details class="payment-submit"><summary>Kirim bukti pembayaran</summary><p class="muted">Anda dapat membayar sebagian atau lunas. Admin akan memeriksa bukti sebelum status pembayaran diperbarui.</p>
                        <form action="{{ route('customer.orders.payments.store',$order) }}" method="post" enctype="multipart/form-data">@csrf
                            <label class="form-field"><span>Nominal pembayaran (Rp)</span><input type="number" name="amount" min="1" max="{{ max(1,$order->total-$paid) }}" required value="{{ old('amount') }}"></label>
                            <label class="form-field"><span>Metode pembayaran</span><input name="method" maxlength="80" required placeholder="Sesuai instruksi pembayaran resmi"></label>
                            <label class="form-field"><span>Referensi transaksi</span><input name="reference" maxlength="120" required></label>
                            <label class="form-field"><span>Bukti pembayaran (JPG, PNG, WebP, PDF · maks. 8 MB)</span><input type="file" name="evidence" accept="image/jpeg,image/png,image/webp,application/pdf" required></label>
                            <button class="green-button" type="submit">Kirim untuk diverifikasi</button>
                        </form>
                        <p class="payment-instructions">Belum menerima instruksi rekening? <a href="{{ config('store.whatsapp_url') }}" target="_blank" rel="noopener noreferrer">Hubungi pemilik DapurVilla</a>.</p>
                    </details>
                @endif
            </article>
        @empty<div class="empty-state">Belum ada tagihan. Tagihan tampil setelah admin mengonfirmasi harga pesanan.</div>@endforelse
        <div class="pagination-links">{{ $orders->links() }}</div>
    </section>
    <section class="customer-panel"><h2>Riwayat pembayaran</h2>@if($payments->isEmpty())<div class="empty-state">Riwayat pembayaran akan muncul setelah Anda mengirim bukti.</div>@else<div class="responsive-table"><table class="customer-table"><thead><tr><th>Pesanan</th><th>Jumlah</th><th>Metode</th><th>Referensi</th><th>Status</th><th>Waktu</th></tr></thead><tbody>@foreach($payments as $payment)<tr><td data-label="Pesanan"><a href="{{ route('customer.orders.show',$payment->order) }}">#{{ $payment->order_id }}</a></td><td data-label="Jumlah">Rp {{ number_format($payment->amount,0,',','.') }}</td><td data-label="Metode">{{ $payment->method }}</td><td data-label="Referensi">{{ $payment->reference }}</td><td data-label="Status">@if($payment->verified_at)<span class="pill">Terverifikasi</span>@elseif($payment->rejection_reason)<span class="pill pill-warning">Ditolak</span><small>{{ $payment->rejection_reason }}</small>@else<span class="pill pill-neutral">Menunggu verifikasi</span>@endif</td><td data-label="Waktu">{{ $payment->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') }}</td></tr>@endforeach</tbody></table></div><div class="pagination-links">{{ $payments->links() }}</div>@endif</section>
</x-customer.layout>
