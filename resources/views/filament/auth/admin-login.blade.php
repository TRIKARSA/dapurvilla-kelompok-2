<main class="grid min-h-screen lg:grid-cols-2">
    <section class="relative hidden min-h-screen overflow-hidden bg-brand-brown text-white lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16">
        <img src="/images/dapur-villa/hero.webp" alt="Hidangan Dapur Villa" class="absolute inset-0 h-full w-full object-cover opacity-35">
        <div class="absolute inset-0 bg-brand-dark/75"></div>
        <a href="/" class="relative z-10 inline-flex items-center gap-3 self-start text-white no-underline">
            <img src="/images/dapur-villa/logo.png" alt="" class="h-14 w-14 rounded-full bg-white object-contain p-1">
            <span><strong class="block font-serif text-xl">Dapur Villa</strong><small class="text-sm text-white/75">Catering rumahan · Gresik</small></span>
        </a>
        <div class="relative z-10 max-w-xl pb-10">
            <p class="mb-4 text-sm font-bold uppercase tracking-[.18em] text-brand-gold">Panel pengelolaan</p>
            <h1 class="mb-5 font-serif text-4xl leading-tight text-white xl:text-5xl">Kelola pesanan Dapur Villa.</h1>
            <p class="max-w-lg text-lg leading-8 text-white/85">Kelola pesanan dan pembayaran dari satu tempat.</p>
        </div>
        <p class="relative z-10 text-xs text-white/70">© {{ now()->year }} Dapur Villa · Gresik, Jawa Timur</p>
    </section>

    <section class="flex min-h-screen items-center justify-center px-5 py-8 sm:px-8 lg:px-12">
        <div class="w-full max-w-md">
            <div class="mb-8 flex items-center justify-between">
                <a href="/" class="inline-flex items-center gap-2 text-sm font-semibold text-brand-brown no-underline hover:text-brand-green-dark">
                    <span aria-hidden="true">←</span> Kembali ke beranda
                </a>
                <a href="/" class="inline-flex items-center gap-2 text-brand-brown no-underline lg:hidden">
                    <img src="/images/dapur-villa/logo.png" alt="" class="h-10 w-10 object-contain">
                    <strong class="font-serif">Dapur Villa</strong>
                </a>
            </div>

            <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-brand-green-dark">Akun administrator</p>
            <h1 class="mb-2 font-serif text-3xl font-bold text-brand-brown sm:text-4xl">Selamat datang kembali</h1>
            <p class="mb-7 text-sm leading-6 text-brand-muted">Masuk untuk mengelola pesanan dan pembayaran Dapur Villa.</p>

            {{ $this->content }}

            <div class="my-6 flex items-center gap-3 text-xs text-brand-muted"><span class="h-px flex-1 bg-brand-border"></span><span>atau</span><span class="h-px flex-1 bg-brand-border"></span></div>
            <a href="{{ route('admin.auth.google.redirect') }}" class="flex min-h-12 w-full items-center justify-center gap-3 rounded-md border border-brand-border bg-white px-4 py-3 text-sm font-semibold text-brand-body no-underline transition hover:bg-[#fffaf0] focus:outline-none focus:ring-2 focus:ring-brand-gold">
                <svg aria-hidden="true" viewBox="0 0 48 48" class="h-5 w-5"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.9c-.58 2.96-2.26 5.48-4.73 7.18l7.62 5.9c4.45-4.1 7.19-10.16 7.19-17.55Z"/><path fill="#FBBC05" d="M10.53 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.9 23.9 0 0 0 0 24c0 3.87.93 7.53 2.56 10.78l7.97-6.19Z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.9l-7.62-5.9c-2.12 1.43-4.84 2.28-8.28 2.28-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.2C6.51 42.62 14.62 48 24 48Z"/></svg>
                Lanjutkan dengan Google
            </a>

            <p class="mt-7 text-center text-sm text-brand-muted">Pelanggan? <a href="{{ route('login') }}" class="font-bold text-brand-green-dark underline decoration-brand-green/40 underline-offset-4 hover:text-brand-brown">Masuk di halaman pelanggan</a></p>
        </div>
    </section>
</main>
