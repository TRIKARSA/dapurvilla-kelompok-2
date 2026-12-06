<x-customer.layout active="dashboard">
    <x-slot:title>Beranda pelanggan</x-slot:title>

    <div class="mx-auto max-w-[70rem] space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="m-0 min-w-0 break-words text-[clamp(1.7rem,3vw,2.35rem)] leading-tight font-semibold text-brand-dark">Halo, {{ auth()->user()->name }}</h1>
            <a class="inline-flex min-h-11 items-center gap-2 rounded border border-[#d2c4b4] bg-white px-3.5 text-sm font-bold text-brand-brown hover:bg-[#f2ebe0]" href="{{ route('customer.catalog') }}">Pesan menu <span aria-hidden="true">→</span></a>
        </header>

        <div class="grid gap-4 md:grid-cols-[minmax(0,1.6fr)_minmax(14rem,1fr)]">
            @if($featuredOrder)
                <section class="min-w-0 overflow-hidden rounded-md bg-[#283429] p-5 text-[#fff9ef] sm:p-6" aria-labelledby="featured-order">
                    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3">
                        <div>
                            <h2 id="featured-order" class="mb-2 font-sans text-sm font-semibold text-[#d3ddc3]">{{ $upcoming ? 'Pesanan berikutnya' : 'Pesanan terbaru yang masih aktif' }}</h2>
                            <p class="text-sm text-[#d3ddc3]">#{{ $featuredOrder->id }} · {{ App\Services\Store::CUSTOMER_STATUSES[$featuredOrder->status] }}</p>
                        </div>
                        @if($featuredOrder->scheduled_at)
                            @php
                                $scheduled = $featuredOrder->scheduled_at->timezone(config('app.timezone'))->locale('id');
                            @endphp
                            <time datetime="{{ $scheduled->toIso8601String() }}" class="border-l border-[#61715a] pl-3">
                                <span class="block font-serif text-xl">{{ $scheduled->translatedFormat('j M') }}</span>
                                <span class="text-xs text-[#d3ddc3]">{{ $scheduled->format('H:i') }} WIB</span>
                            </time>
                        @endif
                    </div>
                    <p class="mt-4 break-words font-serif text-[clamp(1.25rem,2.4vw,1.8rem)] leading-snug">{{ $featuredOrder->item }}</p>
                    <p class="mt-1 text-sm text-[#d3ddc3]">{{ $featuredOrder->quantity }} porsi · {{ $featuredOrder->fulfillment === 'pickup' ? 'Ambil sendiri' : 'Diantar' }}{{ $featuredOrder->scheduled_at ? '' : ' · Belum dijadwalkan' }}</p>
                    <a class="mt-4 inline-flex min-h-11 items-center rounded bg-[#e9eddf] px-3.5 text-sm font-bold text-[#283429] hover:bg-white" href="{{ route('customer.orders.show', $featuredOrder) }}">Detail pesanan →</a>
                    <details class="dashboard-tracking mt-3 border-t border-[#61715a]">
                        <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold">Lacak pesanan</summary>
                        <div class="rounded-sm bg-brand-paper px-3 pb-3 text-brand-body">
                            <x-customer.order-timeline :order="$featuredOrder" :history="$tracking"/>
                        </div>
                    </details>
                </section>
            @else
                <section class="grid min-w-0 overflow-hidden rounded-md bg-[#283429] text-[#fff9ef] sm:grid-cols-[1fr_.8fr]">
                    <div class="flex flex-col items-start justify-center p-5 sm:p-6">
                        <h2 class="mb-2 text-2xl text-[#fff9ef]">Pesan sajian DapurVilla</h2>
                        <p class="text-sm text-[#d3ddc3]">Pilih menu dan jumlah porsi, lalu atur jadwalnya.</p>
                        <a class="mt-4 inline-flex min-h-11 items-center rounded bg-[#e9eddf] px-3.5 text-sm font-bold text-[#283429] hover:bg-white" href="{{ route('customer.catalog') }}">Buka katalog →</a>
                    </div>
                    <img class="hidden h-full w-full object-cover sm:block" src="{{ asset('images/dapur-villa/hero.webp') }}" alt="Sajian DapurVilla" width="838" height="466">
                </section>
            @endif
            <div class="min-w-0 self-start rounded-md border border-brand-border bg-white">
                <section class="border-b border-brand-border p-5 sm:p-6">
                    <h2 class="mb-1.5 font-sans text-sm font-semibold text-[#665748]">Sisa tagihan</h2>
                    <p class="break-words font-serif text-3xl leading-tight text-brand-dark tabular-nums">Rp{{ number_format($billBalance, 0, ',', '.') }}</p>
                    <a class="mt-2 inline-flex min-h-10 items-center text-sm font-bold text-[#355941] hover:underline" href="{{ route('customer.payments.index') }}">Lihat pembayaran →</a>
                </section>
                <dl class="grid grid-cols-2 divide-x divide-brand-border">
                    <div class="p-4 sm:px-6"><dt class="text-sm text-[#665748]">Pesanan aktif</dt><dd class="mt-1 text-2xl font-semibold text-brand-dark tabular-nums">{{ $activeCount }}</dd></div>
                    <div class="p-4 sm:px-6"><dt class="text-sm text-[#665748]">Pesanan selesai</dt><dd class="mt-1 text-2xl font-semibold text-brand-dark tabular-nums">{{ $completedCount }}</dd></div>
                </dl>
            </div>
        </div>

        @if($pendingOrder)
            <section class="rounded-md border border-brand-border bg-brand-paper p-5">
                <h2 class="text-xl">Lanjutkan checkout</h2>
                <form action="{{ url('/orders') }}" method="post" class="resume-order-form">
                    @csrf
                    <label>Menu<input name="item" value="{{ $pendingOrder['item'] ?? '' }}" required maxlength="240"></label>
                    <label>Jumlah<input name="quantity" type="number" min="1" max="10000" value="{{ $pendingOrder['quantity'] ?? 1 }}" required></label>
                    <input type="hidden" name="fulfillment" value="{{ in_array($pendingOrder['fulfillment'] ?? '', ['pickup','delivery'], true) ? $pendingOrder['fulfillment'] : 'pickup' }}">
                    @if(!empty($pendingOrder['address']))<input type="hidden" name="address" value="{{ $pendingOrder['address'] }}">@endif
                    <button class="green-button" type="submit">Lanjutkan checkout</button>
                </form>
            </section>
        @endif

        <div class="grid items-start gap-y-9 lg:grid-cols-[minmax(0,1fr)_minmax(13rem,.44fr)] lg:gap-x-7">
            <div class="min-w-0 space-y-9">
                <section>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4">
                        <h2 class="m-0 text-xl font-semibold text-brand-dark">Pesanan aktif</h2>
                        @if($activeCount > 0)<a class="py-2 text-sm font-semibold hover:underline" href="{{ route('customer.orders.index', ['segment' => 'active']) }}">Semua pesanan aktif →</a>@endif
                    </div>

                    @forelse($active as $order)
                        @php
                            $menu = mb_strtolower($order->item);
                            $image = match (true) {
                                str_contains($menu, 'tumpeng') => 'tumpeng.webp',
                                str_contains($menu, 'snack box') => 'snack-box.webp',
                                str_contains($menu, 'nasi kotak'), str_contains($menu, 'nasi box') => 'nasi-box.webp',
                                default => null,
                            };
                        @endphp
                        <article class="border-t border-brand-border py-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    @if($image)<img src="{{ asset('images/dapur-villa/'.$image) }}" alt="" width="56" height="56" loading="lazy" class="size-12 shrink-0 rounded-sm object-cover sm:size-14">@endif
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-[#6a5a48]">Pesanan #{{ $order->id }}</p>
                                        <h3 class="my-1.5 break-words font-sans text-base font-bold text-brand-dark">{{ $order->item }}</h3>
                                        <p class="text-sm text-[#6a5a48]">{{ $order->quantity }} porsi · {{ $order->fulfillment === 'pickup' ? 'Ambil sendiri' : 'Diantar' }}</p>
                                        <p class="mt-1 text-sm text-[#6a5a48]">{{ $order->scheduled_at ? $order->scheduled_at->timezone(config('app.timezone'))->locale('id')->translatedFormat('j M Y, H:i').' WIB' : 'Belum dijadwalkan' }} · {{ App\Services\Store::PAYMENTS[$order->payment_status] }}</p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 sm:flex-col sm:items-end">
                                    <span class="inline-flex items-baseline gap-2 text-sm font-semibold text-[#355941]"><span class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>{{ App\Services\Store::CUSTOMER_STATUSES[$order->status] }}</span>
                                    <a class="inline-flex min-h-11 items-center text-sm font-semibold hover:underline" href="{{ route('customer.orders.show', $order) }}">Detail pesanan →</a>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="flex items-start gap-4 border-y border-brand-border py-6">
                            <span class="grid size-11 shrink-0 place-items-center rounded-sm bg-[#f1e6d4] text-brand-brown"><x-customer.icon name="bag"/></span>
                            <div><p class="font-semibold text-brand-dark">Belum ada pesanan aktif.</p><p class="mt-1 text-sm text-[#6a5a48]">Pesanan baru bisa dipantau di sini.</p></div>
                        </div>
                    @endforelse
                </section>

                <section>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4">
                        <h2 class="m-0 text-xl font-semibold text-brand-dark">Riwayat pesanan</h2>
                        <a class="py-2 text-sm font-semibold hover:underline" href="{{ route('customer.orders.index') }}">Lihat riwayat →</a>
                    </div>
                    @if($recentOrders->isEmpty())
                        <p class="border-y border-brand-border py-5 text-sm text-[#6a5a48]">Belum ada riwayat pesanan.</p>
                    @else
                        <ul class="divide-y divide-brand-border border-y border-brand-border">
                            @foreach($recentOrders as $order)
                                <li>
                                    <a class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 py-3 text-brand-dark hover:bg-[#f7efe2] sm:px-2" href="{{ route('customer.orders.show', $order) }}">
                                        <span class="min-w-0"><strong class="block break-words text-sm">{{ $order->item }}</strong><small class="text-xs text-[#6a5a48]">#{{ $order->id }} · {{ $order->quantity }} porsi{{ $order->scheduled_at ? ' · '.$order->scheduled_at->timezone(config('app.timezone'))->locale('id')->translatedFormat('j M Y') : '' }}</small></span>
                                        <span class="max-w-36 text-right"><strong class="block text-sm tabular-nums">{{ $order->total === null ? 'Menunggu harga' : 'Rp'.number_format($order->total, 0, ',', '.') }}</strong><small class="text-xs text-[#6a5a48]">{{ App\Services\Store::CUSTOMER_STATUSES[$order->status] }}</small></span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            <aside class="min-w-0 divide-y divide-brand-border rounded-md border border-brand-border bg-white lg:mt-1">
                @if(!auth()->user()->hasCompleteCustomerProfile())
                    <section class="bg-[#f3eddf] p-5">
                        <h2 class="mb-2 text-base font-semibold">Lengkapi profil</h2>
                        <p class="text-sm text-[#6a5a48]">Isi nama, nomor HP, dan alamat utama untuk checkout.</p>
                        <a class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold hover:underline" href="{{ route('customer.profile.edit') }}">Lengkapi sekarang →</a>
                    </section>
                @endif
                <section class="p-5">
                    <h2 class="mb-2 text-base font-semibold">Alamat utama</h2>
                    @if($primaryAddress)
                        <p class="text-sm font-semibold">{{ $primaryAddress->label }} · {{ $primaryAddress->recipient_name }}</p>
                        <p class="mt-1 break-words text-sm text-[#6a5a48]">{{ $primaryAddress->address }}</p>
                        <p class="mt-1 text-sm text-[#6a5a48]">{{ $primaryAddress->recipient_phone }}</p>
                    @else
                        <p class="break-words text-sm text-[#6a5a48]">{{ auth()->user()->primary_address ?: 'Belum ada alamat tersimpan.' }}</p>
                    @endif
                    <a class="inline-flex min-h-11 items-center text-sm font-semibold hover:underline" href="{{ route('customer.addresses.index') }}">Kelola alamat →</a>
                </section>
                <section class="p-5">
                    <h2 class="mb-1 text-base font-semibold">Butuh bantuan?</h2>
                    <a class="flex min-h-11 items-center gap-2 text-sm font-semibold hover:underline" href="{{ config('store.whatsapp_url') }}" target="_blank" rel="noopener noreferrer"><x-customer.icon name="message"/> WhatsApp DapurVilla ↗</a>
                    <a class="flex min-h-11 items-center gap-2 text-sm font-semibold hover:underline" href="{{ config('store.maps_url') }}" target="_blank" rel="noopener noreferrer"><x-customer.icon name="pin"/> Lokasi DapurVilla ↗</a>
                </section>
            </aside>
        </div>
    </div>
</x-customer.layout>
