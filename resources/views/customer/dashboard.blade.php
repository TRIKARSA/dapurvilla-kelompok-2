<x-customer.layout active="dashboard">
    <x-slot:title>Beranda pelanggan</x-slot:title>
    @php
        $customer = auth()->user();
        $profileReady = $customer->hasCompleteCustomerProfile();
        $catalog = route('customer.catalog');
        $ordersUrl = route('customer.orders.index');
        $profileUrl = route('customer.profile.edit');
        $rupiah = fn ($value) => 'Rp'.number_format($value, 0, ',', '.');
        $orderUrl = fn ($order) => $order->public_id ? route('customer.orders.show', $order) : $ordersUrl;
        $date = fn ($value) => $value?->timezone(config('app.timezone'))->locale('id')->translatedFormat('j M Y, H:i');
        $otherActive = $active->reject(fn ($order) => $featuredOrder?->is($order));
    @endphp

    <div class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="m-0 min-w-0 text-3xl leading-tight font-semibold text-brand-dark sm:text-4xl">Halo, {{ $customer->name }}</h1>
            @if($featuredOrder || $pendingOrder)
                <a class="secondary-button" href="{{ $catalog }}">Pesan menu</a>
            @endif
        </header>

        @if($pendingOrder)
            <section class="overflow-hidden rounded-xl border border-[#c8d3b9] bg-[#edf1e4] px-5 py-5 sm:px-6">
                <h2 class="m-0 text-xl text-brand-dark">Lanjutkan checkout</h2>
                @if($profileReady)
                    <form action="{{ url('/orders') }}" method="post" class="mt-3 grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_6rem_auto]">
                        @csrf
                        <label class="grid gap-1"><span>Menu</span><input class="min-h-11 min-w-0 rounded-lg border border-brand-border bg-white px-3" name="item" value="{{ old('item', $pendingOrder['item'] ?? '') }}" required maxlength="240"></label>
                        <label class="grid gap-1"><span>Porsi</span><input class="min-h-11 min-w-0 rounded-lg border border-brand-border bg-white px-3" name="quantity" type="number" min="1" max="10000" value="{{ old('quantity', $pendingOrder['quantity'] ?? 1) }}" required></label>
                        @foreach(['fulfillment', 'address', 'address_id', 'scheduled_at', 'customer_notes'] as $field)
                            @if(filled($pendingOrder[$field] ?? null))
                                <input type="hidden" name="{{ $field }}" value="{{ $pendingOrder[$field] }}">
                            @endif
                        @endforeach
                        <button class="green-button" type="submit">Ajukan pesanan</button>
                    </form>
                    <p class="mt-3 text-sm text-[#43553d]">{{ ($pendingOrder['fulfillment'] ?? 'pickup') === 'delivery' ? 'Diantar' : 'Ambil sendiri' }}@if(!empty($pendingOrder['scheduled_at'])) · {{ $date(\Illuminate\Support\Carbon::parse($pendingOrder['scheduled_at'])) }} WIB @endif</p>
                @else
                    <p class="mt-2 text-[#43553d]">Lengkapi nama, nomor HP, dan alamat utama untuk melanjutkan pesanan.</p>
                    <a class="green-button mt-4" href="{{ $profileUrl }}">Lengkapi profil</a>
                @endif
            </section>
        @endif

        <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(13rem,.46fr)]">
            @if($featuredOrder)
                <section class="min-w-0 rounded-xl border border-brand-border bg-brand-paper p-5 sm:p-6" aria-labelledby="next-order">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="next-order" class="m-0 text-xl">{{ $upcoming ? 'Pesanan berikutnya' : 'Pesanan yang sedang berjalan' }}</h2>
                        <span class="pill">{{ \App\Services\Store::CUSTOMER_STATUSES[$featuredOrder->status] }}</span>
                    </div>
                    <p class="mt-4 break-words font-semibold text-brand-dark">{{ $featuredOrder->item }}</p>
                    <p class="mt-1 text-sm text-[#6a5a48]">{{ $featuredOrder->quantity }} porsi · {{ $featuredOrder->fulfillment === 'pickup' ? 'Ambil sendiri' : 'Diantar' }}</p>
                    <p class="mt-1 text-sm text-[#6a5a48]">{{ $featuredOrder->scheduled_at ? $date($featuredOrder->scheduled_at).' WIB' : 'Jadwal belum ditentukan' }}</p>
                    <a class="green-button mt-4" href="{{ $orderUrl($featuredOrder) }}">{{ $featuredOrder->public_id ? 'Lacak pesanan' : 'Lihat daftar pesanan' }}</a>
                </section>
            @else
                <section class="grid min-w-0 overflow-hidden rounded-xl bg-[#e9dfcb] min-[560px]:grid-cols-[1fr_.75fr]">
                    <div class="p-5 sm:p-6">
                        <h2 class="m-0 text-2xl">Pesan untuk acara Anda</h2>
                        <p class="mt-2 text-sm text-[#5e4d3d]">Nasi kotak, tumpeng, dan snack box dari Dapur Villa.</p>
                        <a class="primary-button mt-4" href="{{ $catalog }}"><x-customer.icon name="grid"/>Lihat katalog</a>
                    </div>
                    <img src="{{ asset('images/dapur-villa/hero.webp') }}" alt="" width="838" height="466" class="aspect-[3/1] w-full object-cover min-[560px]:aspect-auto min-[560px]:h-full">
                </section>
            @endif
            <div class="min-w-0 divide-y divide-brand-border rounded-xl border border-brand-border bg-brand-paper">
                @if($billBalance > 0)
                    <section class="p-5">
                        <h2 class="m-0 text-base">Sisa tagihan</h2>
                        <p class="mt-1 break-words text-2xl font-semibold tabular-nums text-brand-dark">{{ $rupiah($billBalance) }}</p>
                        <a class="secondary-button mt-3" href="{{ route('customer.payments.index') }}">Lihat pembayaran</a>
                    </section>
                @endif
                @if(!$profileReady && !$pendingOrder)
                    <section class="p-5">
                        <h2 class="m-0 text-base">Lengkapi profil</h2>
                        <p class="mt-1 text-sm text-[#6a5a48]">Isi data untuk kebutuhan checkout.</p>
                        <a class="secondary-button mt-3" href="{{ $profileUrl }}">Buka profil</a>
                    </section>
                @else
                    <section class="p-5">
                        <h2 class="m-0 text-base">Alamat utama</h2>
                        <p class="mt-2 break-words text-sm text-[#6a5a48]">{{ $primaryAddress?->address ?: ($customer->primary_address ?: 'Belum ada alamat tersimpan.') }}</p>
                        <a class="secondary-button mt-3" href="{{ route('customer.addresses.index') }}">Kelola alamat</a>
                    </section>
                @endif
            </div>
        </div>

        @if($otherActive->isNotEmpty())
            <section aria-labelledby="active-orders">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-x-3">
                    <h2 id="active-orders" class="m-0 text-xl">Pesanan aktif lainnya</h2>
                    <a class="inline-flex min-h-11 items-center font-semibold underline underline-offset-4" href="{{ route('customer.orders.index', ['segment' => 'active']) }}">Semua pesanan aktif ({{ $activeCount }})</a>
                </div>
                <ul class="divide-y divide-brand-border rounded-xl border border-brand-border bg-brand-paper">
                    @foreach($otherActive as $order)
                        <li><a class="grid gap-1 px-4 py-3 hover:bg-[#f3eee1] sm:grid-cols-[minmax(0,1fr)_auto] sm:gap-3" href="{{ $orderUrl($order) }}">
                            <span><strong class="block break-words text-brand-dark">{{ $order->item }}</strong><small class="text-sm text-[#6a5a48]">{{ $order->quantity }} porsi · {{ $date($order->scheduled_at) ?? 'Belum dijadwalkan' }}</small></span>
                            <span class="text-sm font-semibold text-[#3d5b37]">{{ \App\Services\Store::CUSTOMER_STATUSES[$order->status] }}</span>
                        </a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section aria-labelledby="order-history">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-x-3">
                <h2 id="order-history" class="m-0 text-xl">Riwayat pesanan</h2>
                <a class="inline-flex min-h-11 items-center font-semibold underline underline-offset-4" href="{{ $ordersUrl }}">Lihat semua pesanan</a>
            </div>
            <ul class="divide-y divide-brand-border rounded-xl border border-brand-border bg-brand-paper">
                @forelse($recentOrders as $order)
                    <li><a class="grid gap-1 px-4 py-3 hover:bg-[#f3eee1] sm:grid-cols-[minmax(0,1fr)_auto] sm:gap-3" href="{{ $orderUrl($order) }}">
                        <span><strong class="block break-words text-brand-dark">{{ $order->item }}</strong><small class="text-sm text-[#6a5a48]">{{ \App\Services\Store::CUSTOMER_STATUSES[$order->status] }}</small></span>
                        <span class="font-semibold text-brand-dark tabular-nums">{{ $order->customerPriceLabel($order->total) }}</span>
                    </a></li>
                @empty
                    <li class="px-4 py-5 text-[#6a5a48]">Pesanan yang selesai atau dibatalkan akan tampil di sini.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-customer.layout>
