<footer class="site-footer" id="kontak" aria-label="Informasi Dapur Villa">
    <div class="footer-inner">
        <div class="footer-brand-block">
            <a class="footer-brand" href="{{ route('home') }}">
                <img src="/images/dapur-villa/logo.png" width="56" height="56" alt="">
                <span><strong>Dapur Villa</strong><small>Catering rumahan · Gresik</small></span>
            </a>
            <p>Katering rumahan di Gresik dengan pilihan hidangan untuk berbagai momen dan acara.</p>
            <div class="footer-socials">
                <a href="https://www.instagram.com/villadapur/" target="_blank" rel="noopener noreferrer" aria-label="Instagram Dapur Villa"><x-heroicon-o-camera/></a>
                <a href="https://wa.me/{{ config('store.owner_whatsapp') }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp Dapur Villa"><x-heroicon-o-chat-bubble-left-right/></a>
            </div>
        </div>
        <div class="footer-column">
            <strong>Navigasi</strong>
            <a href="{{ route('home') }}#beranda">Beranda</a>
            <a href="{{ route('home') }}#menu">Menu</a>
            <a href="{{ route('home') }}#tentang">Tentang Kami</a>
            <a href="{{ route('home') }}#kalkulator">Kalkulator Anggaran</a>
        </div>
        <div class="footer-column">
            <strong>Layanan</strong>
            <a href="{{ route('home') }}#menu">Nasi Box</a>
            <a href="{{ route('home') }}#menu">Tumpeng</a>
            <a href="{{ route('home') }}#menu">Snack Box</a>
            <a href="{{ route('home') }}#menu">Thinwall &amp; Bento</a>
            <a href="{{ route('home') }}#menu">Paket lainnya</a>
        </div>
        <div class="footer-column footer-hours">
            <strong><x-heroicon-o-calendar-days/> Jam operasional</strong>
            <span>Senin–Minggu</span>
            <span>08.00–17.00 WIB</span>
            <span class="footer-location"><x-heroicon-o-map-pin/> Gresik, Jawa Timur</span>
            <a href="https://maps.app.goo.gl/4qCrZwaXSSgQVgy6A" target="_blank" rel="noopener noreferrer">Petunjuk arah</a>
        </div>
    </div>
    <div class="footer-bottom"><span>© {{ date('Y') }} Dapur Villa. Hak cipta dilindungi.</span><span>Dibuat untuk setiap momen istimewa.</span></div>
</footer>
