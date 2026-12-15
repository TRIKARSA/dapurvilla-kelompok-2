@props(['active' => 'dashboard'])
@php
    $customer = auth()->user();
    $unread = $customer->unreadNotifications()->count();
    $cartQuantity = collect(session('shopping_cart', []))->sum('quantity');
    $sections = [
        'Pesanan' => [
            ['dashboard', 'customer.dashboard', 'home', 'Beranda'],
            ['orders', 'customer.orders.index', 'bag', 'Pesanan saya'],
            ['payments', 'customer.payments.index', 'card', 'Pembayaran'],
            ['documents', 'customer.documents.index', 'receipt', 'Dokumen transaksi'],
        ],
        'Akun' => [
            ['addresses', 'customer.addresses.index', 'pin', 'Alamat saya'],
            ['profile', 'customer.profile.edit', 'user', 'Profil saya'],
            ['notifications', 'customer.notifications.index', 'bell', 'Notifikasi'],
        ],
        'Layanan' => [
            ['catalog', 'customer.catalog', 'grid', 'Katalog menu'],
            ['cart', 'customer.cart.index', 'cart', 'Keranjang'],
            ['consultation', 'customer.consultation', 'message', 'Konsultasi menu'],
            ['calculator', 'customer.calculator', 'calculator', 'Kalkulator anggaran'],
        ],
    ];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} · DapurVilla</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="customer-shell bg-[#f8f6f0] font-sans text-sm text-brand-body antialiased" x-data="{drawer:false,account:false}" @resize.window="if (window.matchMedia('(min-width: 64rem)').matches) drawer = false" @keydown.escape.window="if (drawer) { drawer = false; $refs.drawerToggle.focus(); } else if (account) { account = false; $refs.accountToggle.focus(); }">
    <a href="#customer-content" class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:bg-white focus:p-3">Lewati ke konten</a>
    <header class="sticky top-0 z-30 border-b border-brand-border bg-brand-paper">
        <div class="mx-auto flex h-[4.25rem] max-w-[100rem] items-center gap-2 px-3 sm:gap-5 sm:px-6">
            <button x-ref="drawerToggle" class="customer-tool lg:hidden" type="button" @click="account = false; drawer = !drawer" :aria-expanded="drawer" aria-controls="customer-navigation" aria-label="Menu navigasi"><x-customer.icon name="menu"/></button>
            <a class="flex min-w-0 items-center gap-2 text-brand-brown lg:w-48" href="{{ route('customer.dashboard') }}">
                <img src="{{ asset('images/dapur-villa/logo.png') }}" alt="" class="size-9 shrink-0 object-contain">
                <span class="truncate font-serif text-[clamp(.95rem,4vw,1.25rem)] font-semibold">DapurVilla</span>
            </a>
            <form class="relative hidden w-full max-w-80 md:block" action="{{ route('customer.catalog') }}" method="get" role="search">
                <label class="sr-only" for="menu-search">Cari menu</label>
                <input id="menu-search" type="search" name="search" value="{{ $active === 'catalog' ? request('search') : '' }}" placeholder="Cari menu…" class="w-full rounded-sm border border-brand-border bg-[#f6f1e7] py-2.5 pr-12 pl-3 text-brand-body">
                <button type="submit" class="customer-tool absolute inset-y-0 right-0" aria-label="Cari"><x-customer.icon name="search"/></button>
            </form>
            <div class="ml-auto flex shrink-0 items-center sm:gap-1">
                <a class="customer-tool" href="{{ route('customer.cart.index') }}" aria-label="Keranjang, {{ $cartQuantity }} item">
                    <x-customer.icon name="cart"/>
                    @if($cartQuantity)<span class="customer-tool-count">{{ $cartQuantity }}</span>@endif
                </a>
                <a class="customer-tool" href="{{ route('customer.notifications.index') }}" aria-label="Notifikasi. Belum dibaca: {{ $unread }}">
                    <x-customer.icon name="bell"/>
                    @if($unread)<span class="customer-tool-count">{{ $unread }}</span>@endif
                </a>
                <div class="relative ml-1 border-l border-brand-border pl-1 sm:ml-2 sm:pl-3">
                    <button x-ref="accountToggle" class="flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-sm px-1 text-brand-brown hover:bg-[#f0e8da]" type="button" @click="drawer = false; account = !account" :aria-expanded="account" aria-controls="customer-account" aria-label="Menu akun">
                        @if($customer->google_avatar)
                            <img src="{{ $customer->google_avatar }}" alt="" referrerpolicy="no-referrer" class="size-8 shrink-0 rounded-full object-cover">
                        @else
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#eee0cc] font-bold">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                        @endif
                        <span class="hidden max-w-40 truncate text-sm font-semibold lg:block">{{ $customer->name }}</span>
                    </button>
                    <div id="customer-account" x-show="account" @click.outside="account = false" x-cloak class="absolute top-full right-0 mt-2 w-44 rounded-sm border border-brand-border bg-white p-1 shadow-sm">
                        <a class="customer-nav-link" href="{{ route('customer.profile.edit') }}">Profil saya</a>
                        <a class="customer-nav-link" href="{{ route('customer.addresses.index') }}">Alamat saya</a>
                        <form action="/logout" method="post">@csrf<button type="submit" class="customer-nav-link w-full">Keluar</button></form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="mx-auto min-h-[calc(100dvh-4.25rem)] max-w-[100rem] lg:grid lg:grid-cols-[13rem_minmax(0,1fr)]">
        <div x-show="drawer" @click="drawer = false; $refs.drawerToggle.focus()" x-cloak class="fixed inset-x-0 top-[4.25rem] bottom-0 z-30 bg-black/35 lg:hidden"></div>
        <aside id="customer-navigation" :class="{ 'invisible -translate-x-full': !drawer }" class="invisible fixed top-[4.25rem] bottom-0 left-0 z-40 flex w-64 -translate-x-full flex-col gap-6 overflow-y-auto border-r border-brand-border bg-brand-paper px-3 py-5 lg:visible lg:sticky lg:z-auto lg:h-[calc(100dvh-4.25rem)] lg:w-auto lg:translate-x-0 lg:px-4 lg:py-7">
            <form class="relative md:hidden" action="{{ route('customer.catalog') }}" method="get" role="search">
                <label class="sr-only" for="mobile-menu-search">Cari menu</label>
                <input id="mobile-menu-search" type="search" name="search" value="{{ $active === 'catalog' ? request('search') : '' }}" placeholder="Cari menu…" class="w-full rounded-sm border border-brand-border bg-white py-2.5 pr-12 pl-3">
                <button type="submit" class="customer-tool absolute inset-y-0 right-0" aria-label="Cari"><x-customer.icon name="search"/></button>
            </form>
            @foreach($sections as $label => $entries)
                <nav aria-label="{{ $label }}" class="space-y-0.5">
                    <p class="px-2 pb-2 text-xs font-bold text-[#766450]">{{ $label }}</p>
                    @foreach($entries as [$key, $route, $icon, $text])
                        <a href="{{ route($route) }}" class="customer-nav-link" @if($active === $key) aria-current="page" @endif><x-customer.icon :name="$icon"/>{{ $text }}@if($key === 'notifications' && $unread)<span class="ml-auto text-xs font-bold">{{ $unread }}</span>@endif</a>
                    @endforeach
                    @if($label === 'Layanan')
                        <a class="customer-nav-link" href="{{ config('store.whatsapp_url') }}" target="_blank" rel="noopener noreferrer"><x-customer.icon name="message"/>Hubungi pemilik <span class="ml-auto" aria-hidden="true">↗</span></a>
                    @endif
                </nav>
            @endforeach
            <form class="mt-auto border-t border-brand-border pt-2" action="/logout" method="post">@csrf<button type="submit" class="customer-nav-link w-full"><x-customer.icon name="logout"/>Keluar</button></form>
        </aside>
        <main id="customer-content" tabindex="-1" :inert="drawer" class="min-w-0 scroll-mt-20 px-4 py-6 sm:px-6 lg:px-8 lg:py-8 xl:px-10">
            <div class="mx-auto max-w-6xl">
                @if($errors->any())
                    <div class="flash flash-error" role="alert"><strong>Periksa kembali isian Anda.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                @if(session('message'))<div class="flash flash-success" role="status">{{ session('message') }}</div>@endif
                {{ $slot }}
                <footer class="customer-footer"><span>© {{ now()->year }} DapurVilla</span><a href="{{ config('store.instagram_url') }}" target="_blank" rel="noopener noreferrer">Instagram @villadapur ↗</a></footer>
            </div>
        </main>
    </div>
    @livewireScripts
</body>
</html>
