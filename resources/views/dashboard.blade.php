@extends('layout')
@section('title','Dashboard pelanggan')
@section('content')
<style>
.buyer-dash{--dash-green:#24523d;--dash-muted:#617067;--dash-line:#e3e8df;--dash-soft:#f3f7f1}
.dash-welcome{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin:22px 0 20px}
.dash-welcome h1{margin:0 0 5px}.dash-welcome p{margin:0;color:var(--dash-muted)}
.dash-profile{display:inline-flex;align-items:center;gap:8px;border-radius:999px;background:#e8f2e7;padding:8px 13px;color:#24523d;font-size:14px;text-decoration:none;font-weight:650}
.dash-profile.incomplete{background:#fff0d8;color:#835418}
.dash-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:20px 0}
.dash-stat{padding:17px 20px;background:#fffdf8;border:1px solid var(--dash-line);border-radius:12px}
.dash-stat span{display:block;color:var(--dash-muted);font-size:13px}.dash-stat strong{display:block;color:#233a2c;font:700 27px/1.2 Georgia,serif;margin-top:7px}
.dash-columns{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(300px,.75fr);gap:18px;align-items:start}
.dash-card{background:#fffdf8;border:1px solid var(--dash-line);border-radius:13px;padding:20px;margin:16px 0;box-shadow:0 8px 24px #233a2c08}
.dash-card h2{margin:0;font-size:23px}.dash-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:15px}
.dash-count{display:inline-flex;min-width:25px;height:25px;align-items:center;justify-content:center;padding:0 7px;border-radius:20px;background:#eaf1e8;color:#24523d;font-size:12px;font-weight:700}
.dash-filters{display:flex;gap:9px;margin-bottom:12px}.dash-filters input,.dash-filters select{margin:0;min-width:0;padding:9px 11px;border-color:#d8e0d7}.dash-filters input{flex:1}
.dash-order{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:15px 0;border-top:1px solid var(--dash-line)}
.dash-order-main{min-width:0}.dash-order-title{font-weight:700;color:#233a2c;text-decoration:none}.dash-order-title:hover{text-decoration:underline}.dash-order-meta{margin:4px 0 0;color:var(--dash-muted);font-size:13px}
.dash-order-side{display:flex;align-items:center;gap:11px;flex-shrink:0}.dash-status{display:inline-flex;border-radius:99px;background:#edf2ec;padding:6px 10px;color:#3d5946;font-size:12px;font-weight:700}
.dash-open{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border:1px solid var(--dash-line);border-radius:50%;text-decoration:none;font-size:18px}
.dash-empty{padding:25px 12px;text-align:center;color:var(--dash-muted);background:#f8faf6;border-radius:10px}
.dash-form label{margin:13px 0}.dash-form .hint{display:block;margin-top:4px;color:var(--dash-muted);font-size:12px}.dash-form button{width:100%;margin-top:8px;padding:12px;font-weight:700}
.dash-preview{margin:14px 0 5px;padding:13px 14px;border:1px dashed #b7c8b8;border-radius:9px;background:var(--dash-soft);color:#36513d;font-size:14px}
.dash-notice{border-radius:10px;padding:12px 14px;margin:12px 0;background:#edf5e9;color:#34533b}
.dash-notice.warning{background:#fff2dd;color:#795421}.dash-notifications{margin-top:17px}.dash-notifications summary{cursor:pointer;font-weight:700;color:#34533b}
.dash-alert{padding:12px 0;border-top:1px solid var(--dash-line)}.dash-alert a{font-weight:650;text-decoration:none}.dash-alert a:hover{text-decoration:underline}.dash-alert p{margin:3px 0 0;color:var(--dash-muted);font-size:12px}
.dash-pagination{display:flex;justify-content:space-between;margin-top:14px}.dash-no-results{display:none;padding:18px;text-align:center;color:var(--dash-muted)}
@media(max-width:800px){.dash-columns{grid-template-columns:1fr}.dash-welcome{align-items:flex-start;flex-direction:column}.dash-stats{gap:9px}.dash-stat{padding:14px}.dash-stat strong{font-size:23px}}
@media(max-width:520px){.dash-stats{grid-template-columns:1fr 1fr}.dash-stat:last-child{grid-column:1/-1}.dash-filters{flex-direction:column}.dash-order{align-items:flex-start}.dash-order-side{flex-direction:column-reverse;align-items:flex-end;gap:6px}}
</style>

<div class="buyer-dash">
    <div class="dash-welcome">
        <div><h1>Halo, {{ explode(' ', trim(auth()->user()->name))[0] }} 👋</h1><p>Kelola pesanan dan lihat kabar terbaru dari Dapurvilla.</p></div>
        <a class="dash-profile {{ auth()->user()->hasCompleteCustomerProfile() ? '' : 'incomplete' }}" href="{{ route('profile.edit') }}">
            {{ auth()->user()->hasCompleteCustomerProfile() ? '✓ Profil lengkap' : 'Lengkapi profil →' }}
        </a>
    </div>

    @if(!auth()->user()->hasCompleteCustomerProfile())
        <div class="dash-notice warning">Lengkapi nama, nomor telepon, dan alamat utama agar bisa checkout dengan cepat.</div>
    @endif

    <div class="dash-stats" aria-label="Ringkasan akun">
        <div class="dash-stat"><span>Total pesanan</span><strong>{{ $orderCount }}</strong></div>
        <div class="dash-stat"><span>Pesanan berjalan</span><strong>{{ $activeOrderCount }}</strong></div>
        <div class="dash-stat"><span>Notifikasi baru</span><strong>{{ $unreadAlertCount }}</strong></div>
    </div>

    <div class="dash-columns">
        <div>
            <section class="dash-card" aria-labelledby="orders-heading">
                <div class="dash-card-head"><h2 id="orders-heading">Pesanan saya</h2><span class="dash-count">{{ $orders->total() }}</span></div>
                @if($orders->count())
                    <div class="dash-filters">
                        <input type="search" id="order-search" placeholder="Cari pesanan…" aria-label="Cari pesanan">
                        <select id="order-status-filter" aria-label="Filter status pesanan">
                            <option value="">Semua status</option>
                            @foreach(App\Services\Store::STATUSES as $key => $status)<option value="{{ $key }}">{{ $status[0] }}</option>@endforeach
                        </select>
                    </div>
                    <div id="order-list" aria-live="polite">
                        @foreach($orders as $order)
                            <article class="dash-order" data-order data-status="{{ $order->status }}" data-search="{{ strtolower($order->public_id.' '.$order->item.' '.App\Services\Store::STATUSES[$order->status][0]) }}">
                                <div class="dash-order-main">
                                    <a class="dash-order-title" href="{{ $order->public_id ? route('orders.show', $order) : route('customer.orders.index') }}">{{ $order->public_id }} · {{ $order->item }}</a>
                                    <p class="dash-order-meta">{{ $order->quantity }} item · {{ $order->fulfillment === 'pickup' ? 'Ambil sendiri' : 'Diantar' }} · {{ App\Services\Store::PAYMENTS[$order->payment_status] }}</p>
                                </div>
                                <div class="dash-order-side"><span class="dash-status">{{ App\Services\Store::STATUSES[$order->status][0] }}</span><a class="dash-open" href="{{ $order->public_id ? route('orders.show', $order) : route('customer.orders.index') }}" aria-label="Lihat pesanan {{ $order->public_id }}">›</a></div>
                            </article>
                        @endforeach
                    </div>
                    <div class="dash-no-results" id="order-no-results">Tidak ada pesanan yang cocok. Coba kata kunci atau status lain.</div>
                    <div class="dash-pagination">@if($orders->previousPageUrl())<a href="{{ $orders->previousPageUrl() }}">← Sebelumnya</a>@else<span></span>@endif @if($orders->nextPageUrl())<a href="{{ $orders->nextPageUrl() }}">Berikutnya →</a>@endif</div>
                @else
                    <div class="dash-empty"><p>Belum ada pesanan. Mulai dengan memilih menu atau paket favorit Anda.</p><a href="#buat-pesanan">Buat pesanan pertama →</a></div>
                @endif

                <details class="dash-notifications" @if($unreadAlertCount) open @endif>
                    <summary>Notifikasi @if($unreadAlertCount)<span class="dash-count">{{ $unreadAlertCount }} baru</span>@endif</summary>
                    @if($alerts->contains(fn ($alert) => !$alert->read_at))<form method="post" action="/notifications/read" style="margin:12px 0">@csrf<button type="submit">Tandai semua dibaca</button></form>@endif
                    @forelse($alerts as $alert)
                        <div class="dash-alert">@php $orderUuid = $orderReferences[$alert->data['order_id'] ?? ''] ?? null; @endphp
                            @if($orderUuid)<a href="{{ route('orders.show', $orderUuid) }}">Lihat pesanan</a>@endif
                            <span>{{ App\Services\Store::STATUSES[$alert->data['status'] ?? ''][0] ?? 'Pembaruan pesanan' }}</span><p>{{ $alert->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i T') }}{{ $alert->read_at ? '' : ' · Belum dibaca' }}</p></div>
                    @empty<p class="dash-order-meta">Belum ada notifikasi.</p>@endforelse
                </details>
            </section>
        </div>

        <section class="dash-card" id="buat-pesanan" aria-labelledby="create-order-heading">
            <div class="dash-card-head"><h2 id="create-order-heading">Buat pesanan</h2><span aria-hidden="true">✦</span></div>
            @if(session('pending_order'))<div class="dash-notice">Pesanan Anda tersimpan. Periksa kembali lalu kirim.</div>@endif
            <form class="dash-form" id="buyer-order-form" action="/orders" method="post">@csrf
                <label>Produk atau permintaan pesanan<input id="order-item" name="item" maxlength="240" required value="{{ old('item', $pendingOrder['item'] ?? $requestedItem) }}" placeholder="Contoh: Paket nasi box ayam bakar"><span class="hint">Tuliskan menu atau kebutuhan acara Anda.</span></label>
                <label>Jumlah<input id="order-quantity" type="number" name="quantity" min="1" max="10000" required value="{{ old('quantity',$pendingOrder['quantity'] ?? 1) }}"></label>
                <label>Metode pemenuhan<select id="order-fulfillment" name="fulfillment"><option value="pickup" @selected(old('fulfillment',$pendingOrder['fulfillment'] ?? 'pickup')==='pickup')>Ambil sendiri</option><option value="delivery" @selected(old('fulfillment',$pendingOrder['fulfillment'] ?? '')==='delivery')>Diantar</option></select></label>
                <div id="delivery-address-wrap" @if(old('fulfillment',$pendingOrder['fulfillment'] ?? 'pickup') !== 'delivery') hidden @endif><label>Alamat pengiriman<textarea id="delivery-address" name="address" maxlength="500" @if(old('fulfillment',$pendingOrder['fulfillment'] ?? 'pickup') === 'delivery') required @endif placeholder="Masukkan alamat tujuan">{{ old('address',$pendingOrder['address'] ?? auth()->user()->primary_address ?? '') }}</textarea></label></div>
                <div class="dash-preview" id="order-preview" aria-live="polite">Ringkasan pesanan akan tampil di sini.</div>
                <button type="submit">Lanjutkan pesanan →</button>
            </form>
        </section>
    </div>
</div>

<script>
(() => {
    const search = document.getElementById('order-search');
    const status = document.getElementById('order-status-filter');
    const rows = [...document.querySelectorAll('[data-order]')];
    const empty = document.getElementById('order-no-results');
    const filterOrders = () => {
        const term = (search?.value || '').trim().toLocaleLowerCase();
        let shown = 0;
        rows.forEach(row => {
            const matches = row.dataset.search.includes(term) && (!status?.value || row.dataset.status === status.value);
            row.hidden = !matches;
            if (matches) shown++;
        });
        if (empty) empty.style.display = shown ? 'none' : 'block';
    };
    search?.addEventListener('input', filterOrders);
    status?.addEventListener('change', filterOrders);

    const method = document.getElementById('order-fulfillment');
    const addressWrap = document.getElementById('delivery-address-wrap');
    const address = document.getElementById('delivery-address');
    const item = document.getElementById('order-item');
    const quantity = document.getElementById('order-quantity');
    const preview = document.getElementById('order-preview');
    const updateOrder = () => {
        if (!method || !addressWrap || !address || !preview) return;
        const delivery = method.value === 'delivery';
        addressWrap.hidden = !delivery;
        address.required = delivery;
        const qty = Math.max(1, Number(quantity?.value || 1));
        const description = (item?.value || '').trim() || 'Pesanan baru';
        preview.textContent = `${qty} × ${description} · ${delivery ? 'Diantar' : 'Ambil sendiri'}${delivery && address.value.trim() ? ` · ${address.value.trim()}` : ''}`;
    };
    [method, address, item, quantity].forEach(input => input?.addEventListener('input', updateOrder));
    method?.addEventListener('change', updateOrder);
    updateOrder();
})();
</script>
@endsection
