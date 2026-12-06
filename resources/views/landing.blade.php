<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Dapur Villa · Catering Rumahan Gresik</title>
    <link rel="icon" href="/images/dapur-villa/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Lora:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/landing.css?v=8">
    <link rel="stylesheet" href="/css/footer.css?v=2">
</head>
@php
    $catalog = collect(config('pricelist'))->groupBy('category', preserveKeys: true);
    $categories = [
        ['name' => 'Nasi Kotak', 'label' => 'Nasi Box', 'cover' => '01-1'],
        ['name' => 'Tumpeng', 'label' => 'Tumpeng', 'cover' => '10-2'],
        ['name' => 'Snack Box', 'label' => 'Snack Box', 'cover' => '09-3'],
        ['name' => 'Nasi Box Thinwall', 'label' => 'Thinwall', 'cover' => '05-1'],
        ['name' => 'Nasi Bento', 'label' => 'Bento', 'cover' => '08-3'],
        ['name' => 'Gado-Gado', 'label' => 'Paket Lainnya', 'cover' => '12-2'],
    ];
    $rupiah = fn ($amount) => 'Rp'.number_format($amount, 0, ',', '.');
@endphp
<body id="beranda">
<a class="skip" href="#konten">Lewati ke konten</a>
<header class="site-header">
    <div class="masthead wrap">
        <a class="brand" href="#beranda" aria-label="Dapur Villa, beranda">
            <img src="/images/dapur-villa/logo.png" alt="">
            <span><strong>Dapur Villa</strong><small>Catering rumahan · Gresik</small></span>
        </a>
        <button class="mobile-menu" id="mobile-menu" type="button" aria-label="Buka navigasi" aria-expanded="false" aria-controls="main-nav"><x-heroicon-o-bars-3/></button>
        <nav id="main-nav" aria-label="Navigasi utama">
            <a href="#beranda">Beranda</a>
            <a href="#menu">Menu</a>
            <a href="#tentang">Tentang Kami</a>
            <button type="button" onclick="document.getElementById('galeri').showModal()">Galeri</button>
            <a href="#kalkulator">Kalkulator</a>
            <a href="#kontak">Kontak</a>
        </nav>
        <div class="header-actions">
            <a class="account-link" href="{{ auth()->check() ? route('dashboard') : route('login') }}"><x-heroicon-o-user/>{{ auth()->check() ? 'Pesanan saya' : 'Masuk' }}</a>
            <a class="btn gold header-cta" href="{{ route('customer.catalog') }}">Pesan Sekarang <x-heroicon-o-arrow-right/></a>
        </div>
    </div>
</header>

<main id="konten">
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero-shade"></div>
        <div class="hero-content wrap">
            <p class="eyebrow"><span aria-hidden="true">✿</span> Catering rumahan berkualitas</p>
            <h1 id="hero-title">Nasi Box, Tumpeng,<br>dan Snack Box</h1>
            <p class="hero-copy">Hidangan rumahan untuk berbagai kebutuhan acara Anda di Gresik.</p>
            <div class="hero-actions">
                <a class="btn gold" href="#menu"><x-heroicon-o-squares-2x2/>Lihat Menu</a>
                <a class="btn outline" href="https://wa.me/{{ config('store.owner_whatsapp') }}" target="_blank" rel="noopener noreferrer"><x-heroicon-o-chat-bubble-left-right/>Hubungi Kami</a>
            </div>
            <ul class="hero-features" aria-label="Keunggulan Dapur Villa">
                <li><x-heroicon-o-home-modern/><span>Rasa rumahan<br>autentik</span></li>
                <li><x-heroicon-o-sparkles/><span>Bahan pilihan<br>dan segar</span></li>
                <li><x-heroicon-o-truck/><span>Diantar atau<br>ambil sendiri</span></li>
                <li><x-heroicon-o-calendar-days/><span>Untuk berbagai<br>acara</span></li>
            </ul>
        </div>
    </section>

    <section id="menu" class="wrap categories-section" aria-labelledby="categories-title">
        <div class="section-heading centered">
            <h2 id="categories-title">Pilih kategori menu</h2>
            <span class="heading-mark" aria-hidden="true"></span>
            <p>Buka kategori untuk melihat semua paket, isi menu, dan harga.</p>
        </div>
        <div class="category-grid">
            @foreach($categories as $category)
                <button class="category-tile" type="button" onclick="document.getElementById('detail-{{ $category['cover'] }}').showModal()" aria-label="Lihat paket {{ $category['label'] }}">
                    <img src="/images/pricelist/{{ $category['cover'] }}.webp" alt="" loading="lazy">
                    <span>{{ $category['label'] }} <span class="tile-arrow" aria-hidden="true"><x-heroicon-o-arrow-right/></span></span>
                </button>
            @endforeach
        </div>
    </section>


    <div class="wrap order-steps-wrap">@include('partials.order-steps')</div>

    <section id="kalkulator" class="wrap calculator-section" aria-labelledby="calculator-title">
        <form class="calculator" id="budget-form">
            <div class="calculator-intro">
                <x-heroicon-o-calculator/>
                <div><h2 id="calculator-title">Kalkulator Anggaran</h2><p>Hitung estimasi biaya catering sesuai jumlah porsi.</p></div>
            </div>
            <label>Jumlah porsi<input id="portion-count" type="number" min="1" max="10000" value="50" required></label>
            <label>Pilih paket
                <select id="package-choice" required>
                    @foreach($catalog as $category => $packages)
                        <optgroup label="{{ $category }}">
                            @foreach($packages as $id => $package)
                                @if($package['price'] !== null)
                                    <option value="{{ $id }}" data-price="{{ $package['price'] }}" @selected($id === '01-1')>{{ $id }} · {{ implode(', ', array_slice($package['items'], 0, 2)) }} — {{ $rupiah($package['price']) }}</option>
                                @endif
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </label>
            <button class="btn gold estimate-button" type="submit">Hitung Estimasi <x-heroicon-o-arrow-right/></button>
            <p id="estimate-result" class="estimate-result" role="status" aria-live="polite"></p>
        </form>
    </section>

    <section id="tentang" class="wrap about-section" aria-labelledby="about-title">
        <img class="about-photo" src="/images/pricelist/tumpeng-utuh.webp" alt="Tumpeng dan pilihan lauk Dapur Villa" loading="lazy">
        <div class="about-copy">
            <p class="eyebrow-dark">Tentang kami</p>
            <h2 id="about-title">Dapur Villa, sajian untuk momen istimewa</h2>
            <p>Dapur Villa adalah katering rumahan di Gresik dengan pilihan nasi kotak, tumpeng, snack box, dan hidangan lainnya. Kami menyiapkan pesanan untuk acara keluarga, kantor, sekolah, dan komunitas.</p>
            <a class="btn outline-dark" href="https://wa.me/{{ config('store.owner_whatsapp') }}" target="_blank" rel="noopener noreferrer">Tanyakan kebutuhan acara <x-heroicon-o-arrow-right/></a>
        </div>
        <ul class="contact-list">
            <li><x-heroicon-o-clock/><span><strong>Buka setiap hari</strong><small>08.00–17.00 WIB</small></span></li>
            <li><x-heroicon-o-map-pin/><span><strong>Gresik, Jawa Timur</strong><a href="https://maps.app.goo.gl/4qCrZwaXSSgQVgy6A" target="_blank" rel="noopener noreferrer">Lihat di Google Maps <x-heroicon-o-arrow-up-right/></a></span></li>
            <li><x-heroicon-o-camera/><span><strong>@villadapur</strong><a href="https://www.instagram.com/villadapur/" target="_blank" rel="noopener noreferrer">Kunjungi Instagram <x-heroicon-o-arrow-up-right/></a></span></li>
            <li><x-heroicon-o-chat-bubble-left-right/><span><strong>{{ config('store.owner_whatsapp') }}</strong><a href="https://wa.me/{{ config('store.owner_whatsapp') }}" target="_blank" rel="noopener noreferrer">Hubungi via WhatsApp <x-heroicon-o-arrow-up-right/></a></span></li>
        </ul>
    </section>

    @foreach($categories as $category)
        @php($packages = $catalog[$category['name']] ?? collect())
        <dialog class="package-dialog" id="detail-{{ $category['cover'] }}" aria-label="{{ $category['label'] }}">
            <div class="dialog-heading"><div><p class="eyebrow-dark">Katalog Dapur Villa</p><h2>{{ $category['label'] }}</h2></div><form method="dialog"><button class="dialog-close" aria-label="Tutup">×</button></form></div>
            @foreach($packages as $id => $package)
                <article class="package-row">
                    <img src="/images/pricelist/{{ $id }}.webp" alt="{{ $category['label'] }}: {{ implode(', ', array_slice($package['items'], 0, 2)) }}" loading="lazy">
                    <div>
                        <p class="eyebrow-dark">Paket {{ $id }}</p>
                        <h3>{{ implode(' · ', array_slice($package['items'], 0, 2)) ?: $category['label'] }}</h3>
                        @if(count($package['items']) > 2)<p>{{ implode(', ', array_slice($package['items'], 2)) }}</p>@endif
                        <strong>{{ $package['price'] === null ? 'Harga dikonfirmasi admin' : $rupiah($package['price']) }}</strong>
                        <a class="btn gold" href="{{ route('customer.catalog', ['search' => implode(' ', array_slice($package['items'], 0, 2))]) }}">Pilih paket</a>
                    </div>
                </article>
            @endforeach
        </dialog>
    @endforeach

    <dialog id="galeri" class="gallery-dialog" aria-label="Galeri hidangan">
        <div class="dialog-heading"><div><p class="eyebrow-dark">Dapur Villa</p><h2>Galeri hidangan</h2></div><form method="dialog"><button class="dialog-close" aria-label="Tutup">×</button></form></div>
        <div class="gallery-grid">
            @foreach($categories as $category)
                <figure><img src="/images/pricelist/{{ $category['cover'] }}.webp" alt="{{ $category['label'] }} Dapur Villa" loading="lazy"><figcaption>{{ $category['label'] }}</figcaption></figure>
            @endforeach
        </div>
    </dialog>
</main>

@include('partials.footer')
<script>
const menuButton = document.getElementById('mobile-menu');
const mainNav = document.getElementById('main-nav');
menuButton.addEventListener('click', () => {
    const isOpen = mainNav.classList.toggle('is-open');
    menuButton.setAttribute('aria-expanded', String(isOpen));
});
mainNav.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
    mainNav.classList.remove('is-open');
    menuButton.setAttribute('aria-expanded', 'false');
}));

document.getElementById('budget-form').addEventListener('submit', event => {
    event.preventDefault();
    const count = Number(document.getElementById('portion-count').value);
    const select = document.getElementById('package-choice');
    const option = select.selectedOptions[0];
    const price = Number(option.dataset.price);
    if (!Number.isFinite(count) || count < 1 || !Number.isFinite(price)) return;
    const total = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(count * price);
    const result = document.getElementById('estimate-result');
    result.textContent = `Estimasi ${count} porsi ${option.text.split(' — ')[0]}: ${total}. Harga akhir dikonfirmasi admin.`;
    result.classList.add('is-visible');
});
</script>
</body>
</html>
