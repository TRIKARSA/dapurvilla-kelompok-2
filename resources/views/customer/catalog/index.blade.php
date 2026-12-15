<x-customer.layout active="catalog">
    <x-slot:title>Katalog menu</x-slot:title>
    <header class="grid overflow-hidden rounded-xl border border-brand-border bg-[#f1e7d6] sm:grid-cols-[minmax(0,1fr)_minmax(0,.75fr)]">
        <div class="self-center p-5 sm:p-7">
            <h1 class="m-0 text-3xl font-bold leading-tight sm:text-4xl">Menu Dapur Villa</h1>
            <p class="mt-2 max-w-sm text-[#655343]">Pilih nasi kotak, tumpeng, atau snack box. Tentukan jumlah porsi sebelum memasukkan paket ke keranjang.</p>
            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2">
                <a class="primary-button" href="{{ route('customer.cart.index') }}"><x-customer.icon name="cart"/>Keranjang ({{ collect(session('shopping_cart', []))->sum('quantity') }})</a>
                <a class="inline-flex min-h-11 items-center font-semibold text-[#40583a] underline underline-offset-4" href="{{ route('customer.consultation') }}">Konsultasi menu</a>
            </div>
        </div>
        <img class="h-36 w-full object-cover sm:h-full sm:max-h-72" src="{{ asset('images/dapur-villa/hero.webp') }}" alt="" width="838" height="466">
    </header>

    <section class="mt-6" aria-labelledby="catalog-results">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-x-4">
            <h2 id="catalog-results" class="m-0 text-xl font-semibold">Daftar paket</h2>
            <p class="text-sm text-stone-600">{{ count($packages) }} paket</p>
        </div>
        <form class="mb-4 grid gap-3 rounded-xl border border-brand-border bg-brand-paper p-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,.65fr)_auto] sm:items-end" method="get" role="search" aria-label="Filter paket">
            <label class="grid min-w-0 gap-1 font-semibold"><span>Cari hidangan</span><input class="min-h-11 w-full rounded-lg border border-brand-border bg-white px-3 font-normal" type="search" name="search" value="{{ request()->string('search') }}" placeholder="Contoh: ayam bakar"></label>
            <label class="grid min-w-0 gap-1 font-semibold"><span>Kategori</span><select class="min-h-11 w-full rounded-lg border border-brand-border bg-white px-3 font-normal" name="category"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>@endforeach</select></label>
            <button class="green-button" type="submit">Cari menu</button>
        </form>

        @if($packages)
            <div class="grid items-start gap-4 min-[560px]:grid-cols-2 xl:grid-cols-3">
                @foreach($packages as $key => $package)
                    @php
                        $name = $package['name'];
                    @endphp
                    <article id="paket-{{ $key }}" class="scroll-mt-28 flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-brand-border bg-brand-paper">
                        <img class="aspect-[4/3] w-full bg-[#efe7d8] object-cover" src="{{ $package['image_url'] }}" alt="" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}">
                        <div class="flex flex-1 flex-col p-4">
                            <p class="mb-1 text-xs font-semibold text-[#52654a]">{{ $package['category'] }}</p>
                            <h3 class="m-0 font-sans text-base leading-snug font-bold">{{ $name }}</h3>
                            @if(count($package['items']) > 2)
                                <details class="mt-1 text-sm leading-relaxed text-stone-700">
                                    <summary class="min-h-11 cursor-pointer py-2.5 font-semibold underline underline-offset-4">Lihat isi paket</summary>
                                    <ul class="list-disc space-y-1 ps-5">
                                        @foreach($package['items'] as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                            <p class="mt-auto pt-3 font-bold tabular-nums text-brand-dark">
                                @if($package['price'] === null)
                                    Harga dikonfirmasi admin
                                @else
                                    <span class="text-lg">Rp {{ number_format($package['price'], 0, ',', '.') }}</span>
                                    <span class="text-xs font-medium text-[#6d6055]">/ porsi</span>
                                @endif
                            </p>
                            <form class="mt-3 border-t border-brand-border pt-3" action="{{ route('customer.cart.add') }}" method="post"
                                x-data="{ quantity: 1, step(change) { this.quantity = Math.min(10000, Math.max(1, Math.trunc(Number(this.quantity) || 0) + change)); } }">
                                @csrf
                                <input type="hidden" name="package" value="{{ $key }}">
                                <label for="porsi-{{ $key }}" class="mb-1.5 block text-xs font-semibold">Jumlah porsi<span class="sr-only"> {{ $name }}</span></label>
                                <div class="flex flex-wrap items-stretch gap-2">
                                    <div class="inline-flex max-w-full items-center rounded-lg border border-brand-border bg-white">
                                        <button x-cloak type="button" class="grid size-11 shrink-0 place-items-center rounded-l-lg text-[#40583a] hover:bg-[#edf1e6] disabled:cursor-default disabled:bg-white disabled:text-[#82766b]"
                                            aria-label="Kurangi porsi {{ $name }}" @click="step(-1)" :disabled="quantity !== '' && Number(quantity) <= 1">
                                            <x-heroicon-o-minus class="size-5"/>
                                        </button>
                                        <input id="porsi-{{ $key }}" class="h-11 w-13 min-w-0 border-x border-brand-border bg-transparent text-center text-base font-semibold tabular-nums [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                            type="number" name="quantity" inputmode="numeric" value="1" min="1" max="10000" required x-model.number="quantity">
                                        <button x-cloak type="button" class="grid size-11 shrink-0 place-items-center rounded-r-lg text-[#40583a] hover:bg-[#edf1e6] disabled:cursor-default disabled:bg-white disabled:text-[#82766b]"
                                            aria-label="Tambah porsi {{ $name }}" @click="step(1)" :disabled="Number(quantity) >= 10000">
                                            <x-heroicon-o-plus class="size-5"/>
                                        </button>
                                    </div>
                                    <button class="green-button grow gap-2 px-3" type="submit" aria-label="Tambah {{ $name }} ke keranjang">
                                        <x-customer.icon name="cart"/>Tambah ke keranjang
                                    </button>
                                </div>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="customer-panel empty-state">
                <p class="font-semibold text-brand-dark">Menu tidak ditemukan.</p>
                <a class="secondary-button mt-3" href="{{ route('customer.catalog') }}">Lihat semua menu</a>
            </div>
        @endif
    </section>
</x-customer.layout>
