@extends('layout')

@php
    $title = $register ? 'Buat akun' : 'Masuk ke Dapur Villa';
    $form = $register ? url('/register') : route('login.submit');
    $google = route('auth.google.redirect');
@endphp

@section('title', $title)
@section('content')
<main class="account-screen">
    <div class="account-frame">
        <div class="account-content">
            <a class="account-brand" href="{{ route('home') }}">
                <img src="{{ asset('images/dapur-villa/logo.png') }}" alt="" width="42" height="42">
                <span>Dapur Villa</span>
            </a>

            <h1>{{ $title }}</h1>
            <p class="account-intro">{{ $register ? 'Simpan alamat dan pantau pesanan katering Anda.' : 'Masuk dengan Google atau email akun Anda.' }}</p>

            @if(session('message'))<div class="account-feedback" role="status">{{ session('message') }}</div>@endif
            @error('google')<p class="account-feedback account-error" role="alert">{{ $message }}</p>@enderror
            @error('code')<p class="account-feedback account-error" role="alert">{{ $message }}</p>@enderror

            <a class="account-google" href="{{ $google }}">
                <svg aria-hidden="true" viewBox="0 0 48 48" width="19" height="19"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C36.9 2.56 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.9c-.58 2.96-2.26 5.48-4.73 7.18l7.62 5.9c4.45-4.1 7.18-10.13 7.18-17.55Z"/><path fill="#FBBC05" d="M10.53 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.27-3.13.76-4.59l-7.98-6.19C.9 16.48 0 20.14 0 24c0 3.87.92 7.52 2.53 10.78l8-6.19Z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.79l-7.62-5.9c-2.12 1.43-4.84 2.26-8.28 2.26-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/></svg>
                Lanjutkan dengan Google
            </a>
            <p class="account-divider">atau gunakan email</p>

            <form class="account-form" method="post" action="{{ $form }}">
                @csrf
                @if($register)
                    <label for="sign-in-name">Nama lengkap</label>
                    <input id="sign-in-name" name="name" maxlength="120" autocomplete="name" value="{{ old('name') }}" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')<p class="account-field-error" id="name-error">{{ $message }}</p>@enderror
                @endif

                <label for="sign-in-email">Email</label>
                <input id="sign-in-email" type="email" name="email" required autocomplete="email" value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<p class="account-field-error" id="email-error">{{ $message }}</p>@enderror

                <label for="sign-in-password">Kata sandi</label>
                <div class="account-password">
                    <input id="sign-in-password" type="password" name="password" required autocomplete="{{ $register ? 'new-password' : 'current-password' }}" @if($register) minlength="12" @endif @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    <button type="button" hidden data-password-toggle aria-controls="sign-in-password" aria-label="Tampilkan kata sandi" aria-pressed="false">Lihat</button>
                </div>
                @error('password')<p class="account-field-error" id="password-error">{{ $message }}</p>@enderror

                @if($register)
                    <label for="sign-in-confirmation">Ulangi kata sandi</label>
                    <input id="sign-in-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                    <p class="account-hint">Gunakan minimal 12 karakter.</p>
                @endif

                <button type="submit" class="account-primary">{{ $register ? 'Buat akun' : 'Masuk' }}</button>
            </form>

            <div class="account-links">
                <span>{{ $register ? 'Sudah memiliki akun?' : 'Belum memiliki akun?' }}
                <a href="{{ $register ? route('login') : url('/register') }}">{{ $register ? 'Masuk' : 'Daftar' }}</a></span>
            </div>
        </div>
        <div class="account-photo" aria-hidden="true">
            <img src="{{ asset('images/pricelist/tumpeng-utuh.webp') }}" alt="" width="360" height="640">
        </div>
    </div>
</main>
<script>
    const passwordToggle = document.querySelector('[data-password-toggle]');
    if (passwordToggle) {
        const passwordInput = document.getElementById(passwordToggle.getAttribute('aria-controls'));
        passwordToggle.hidden = false;
        passwordToggle.addEventListener('click', () => {
            const show = passwordInput.type === 'password';
            passwordInput.type = show ? 'text' : 'password';
            passwordToggle.textContent = show ? 'Sembunyi' : 'Lihat';
            passwordToggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            passwordToggle.setAttribute('aria-pressed', String(show));
        });
    }
</script>
@endsection
