@extends('layout')
@section('title', $register ? 'Daftar pelanggan' : 'Masuk')
@section('content')
<main class="grid min-h-screen lg:grid-cols-2">
    <section class="relative hidden min-h-screen overflow-hidden bg-brand-brown text-white lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16">
        <img src="/images/dapur-villa/hero.webp" alt="Hidangan Dapur Villa" class="absolute inset-0 h-full w-full object-cover opacity-35">
        <div class="absolute inset-0 bg-brand-dark/75"></div>
        <a href="/" class="relative z-10 inline-flex items-center gap-3 self-start text-white no-underline">
            <img src="/images/dapur-villa/logo.png" alt="" class="h-14 w-14 rounded-full bg-white object-contain p-1">
            <span><strong class="block font-serif text-xl">Dapur Villa</strong><small class="text-sm text-white/75">Catering rumahan · Gresik</small></span>
        </a>
        <div class="relative z-10 max-w-xl pb-10">
            <p class="mb-4 text-sm font-bold uppercase tracking-[.18em] text-brand-gold">Sajian untuk momen istimewa</p>
            <h1 class="mb-5 font-serif text-4xl leading-tight text-white xl:text-5xl">Pesan hidangan rumahan untuk acara Anda.</h1>
            <p class="max-w-lg text-lg leading-8 text-white/85">Pilih menu, atur jadwal, lalu pantau pesanan dan pembayaran dari satu akun.</p>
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

            <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-brand-green-dark">Akun pelanggan</p>
            <h1 class="mb-2 font-serif text-3xl font-bold text-brand-brown sm:text-4xl">{{ $register ? 'Buat akun Anda' : 'Selamat datang kembali' }}</h1>
            <p class="mb-7 text-sm leading-6 text-brand-muted">{{ $register ? 'Daftar untuk mengelola pesanan, pembayaran, dan alamat Anda.' : 'Masuk untuk melihat pesanan dan melanjutkan pemesanan Anda.' }}</p>

            @if(session('message'))
                <div class="mb-5 rounded-md border border-brand-green/30 bg-brand-green/10 px-4 py-3 text-sm text-brand-body" role="status">{{ session('message') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-5 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <p class="mb-1 font-semibold">Periksa kembali data yang dimasukkan.</p>
                    <ul class="list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="post" action="{{ $register ? '/register' : '/login' }}" class="space-y-4">
                @csrf
                @if($register)
                    <label class="block text-sm font-semibold text-brand-body">Nama lengkap
                        <input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}" class="mt-1.5 block w-full rounded-md border border-brand-border bg-white px-3.5 py-3 font-normal text-brand-body outline-none transition focus:border-brand-green-dark focus:ring-2 focus:ring-brand-green/20" placeholder="Nama Anda">
                    </label>
                @endif
                <label class="block text-sm font-semibold text-brand-body">Email
                    <input type="email" name="email" required autocomplete="email" value="{{ old('email') }}" class="mt-1.5 block w-full rounded-md border border-brand-border bg-white px-3.5 py-3 font-normal text-brand-body outline-none transition focus:border-brand-green-dark focus:ring-2 focus:ring-brand-green/20" placeholder="nama@email.com">
                </label>
                <label class="block text-sm font-semibold text-brand-body">Kata sandi
                    <input type="password" name="password" required autocomplete="{{ $register ? 'new-password' : 'current-password' }}" class="mt-1.5 block w-full rounded-md border border-brand-border bg-white px-3.5 py-3 font-normal text-brand-body outline-none transition focus:border-brand-green-dark focus:ring-2 focus:ring-brand-green/20" placeholder="{{ $register ? 'Minimal 12 karakter' : 'Masukkan kata sandi' }}">
                </label>
                @if($register)
                    <label class="block text-sm font-semibold text-brand-body">Ulangi kata sandi
                        <input type="password" name="password_confirmation" autocomplete="new-password" required class="mt-1.5 block w-full rounded-md border border-brand-border bg-white px-3.5 py-3 font-normal text-brand-body outline-none transition focus:border-brand-green-dark focus:ring-2 focus:ring-brand-green/20" placeholder="Ketik ulang kata sandi">
                    </label>
                    <p class="-mt-2 text-xs text-brand-muted">Gunakan minimal 12 karakter untuk kata sandi.</p>
                @endif
                <button type="submit" class="flex min-h-12 w-full items-center justify-center rounded-md bg-brand-brown px-4 py-3 font-semibold text-white transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-gold focus:ring-offset-2">
                    {{ $register ? 'Buat akun' : 'Masuk ke akun' }}
                </button>
            </form>

            <div class="my-6 flex items-center gap-3 text-xs text-brand-muted"><span class="h-px flex-1 bg-brand-border"></span><span>atau</span><span class="h-px flex-1 bg-brand-border"></span></div>
            <a href="{{ route('auth.google.redirect') }}" class="flex min-h-12 w-full items-center justify-center gap-3 rounded-md border border-brand-border bg-white px-4 py-3 text-sm font-semibold text-brand-body no-underline transition hover:bg-[#fffaf0] focus:outline-none focus:ring-2 focus:ring-brand-gold">
                <svg aria-hidden="true" viewBox="0 0 48 48" class="h-5 w-5"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.9c-.58 2.96-2.26 5.48-4.73 7.18l7.62 5.9c4.45-4.1 7.19-10.16 7.19-17.55Z"/><path fill="#FBBC05" d="M10.53 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.9 23.9 0 0 0 0 24c0 3.87.93 7.53 2.56 10.78l7.97-6.19Z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.9l-7.62-5.9c-2.12 1.43-4.84 2.28-8.28 2.28-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.2C6.51 42.62 14.62 48 24 48Z"/></svg>
                Lanjutkan dengan Google
            </a>

            <p class="mt-7 text-center text-sm text-brand-muted">
                {{ $register ? 'Sudah punya akun?' : 'Belum punya akun?' }}
                <a href="{{ $register ? '/login' : '/register' }}" class="font-bold text-brand-green-dark underline decoration-brand-green/40 underline-offset-4 hover:text-brand-brown">{{ $register ? 'Masuk' : 'Daftar sekarang' }}</a>
            </p>
            <p class="mt-7 text-center text-xs leading-5 text-brand-muted">Dengan menggunakan akun, Anda dapat mengelola pesanan dan informasi pelanggan di Dapur Villa.</p>
        </div>
    </section>
</main>
@endsection
