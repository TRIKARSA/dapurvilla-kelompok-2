<x-customer.layout active="catalog">
    <x-slot:title>Katalog Menu</x-slot:title>
    <div class="customer-page-heading"><div><h1>Katalog Menu</h1><p>Pilih paket dari daftar harga DapurVilla.</p></div><a class="secondary-button" href="{{ route('customer.cart.index') }}">Buka keranjang ({{ collect(session('shopping_cart', []))->sum('quantity') }})</a></div>
    <form class="catalog-filters" method="get"><label class="form-field"><span>Cari menu</span><input type="search" name="search" value="{{ request('search') }}" placeholder="Cari isi menu…"></label><label class="form-field"><span>Kategori</span><select name="category"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category }}" @selected($selectedCategory===$category)>{{ $category }}</option>@endforeach</select></label><button class="secondary-button" type="submit">Terapkan</button></form>
    @if(count($packages))<div class="catalog-grid">
        @foreach($packages as $key=>$package)
            @php($image = str_contains(mb_strtolower($package['category']), 'tumpeng') ? '/images/dapur-villa/tumpeng.webp' : (str_contains(mb_strtolower($package['category']), 'snack') ? '/images/dapur-villa/snack-box.webp' : '/images/dapur-villa/nasi-box.webp'))
            <article class="catalog-card"><img src="{{ $image }}" alt="{{ $package['category'] }} DapurVilla" loading="lazy"><div class="catalog-card-content"><small>{{ $package['category'] }} · Paket {{ $key }}</small><h2>{{ implode(' · ', $package['items']) }}</h2><strong>Mulai Rp {{ number_format($package['price'],0,',','.') }} / porsi</strong><form action="{{ route('customer.cart.add') }}" method="post">@csrf<input type="hidden" name="package" value="{{ $key }}"><label class="quantity-field">Jumlah porsi<input type="number" name="quantity" value="1" min="1" max="10000" required></label><button class="green-button" type="submit">Tambah ke keranjang</button></form></div></article>
        @endforeach
    </div>@else<div class="customer-panel empty-state">Menu tidak ditemukan. Coba kategori atau kata kunci lain.</div>@endif
</x-customer.layout>
