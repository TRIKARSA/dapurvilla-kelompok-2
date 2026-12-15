@extends('layout')
@section('title', $secret ? 'Aktifkan verifikasi dua faktor' : 'Verifikasi dua faktor')
@section('content')
<x-security-card
    :title="$secret ? 'Aktifkan verifikasi dua faktor' : 'Verifikasi dua faktor'"
    :description="$secret ? 'Pindai QR dengan aplikasi autentikator, lalu masukkan kode 6 digit yang muncul.' : 'Masukkan kode 6 digit dari aplikasi autentikator atau satu kode pemulihan.'"
>
    @if($secret)
        <div class="security-qr"><img src="{{ $qr }}" width="156" height="156" alt="QR untuk menambahkan Dapur Villa ke aplikasi autentikator"></div>
        <details class="security-manual" @if($errors->has('code')) open @endif>
            <summary>Gunakan kunci manual</summary>
            <p>Tambahkan akun berbasis waktu bernama Dapur Villa.</p>
            <code>{{ $secret }}</code>
        </details>
    @endif

    <form method="post" action="{{ route('two-factor.verify') }}" class="security-form">
        @csrf
        <label for="code">{{ $secret ? 'Kode dari aplikasi' : 'Kode verifikasi atau pemulihan' }}</label>
        <input id="code" name="code" autocomplete="one-time-code" spellcheck="false" autocapitalize="off"
            @if($secret) inputmode="numeric" pattern="[0-9]{6}" maxlength="6" @else maxlength="64" @endif
            @error('code') aria-invalid="true" aria-describedby="code-error" @enderror required>
        @error('code')<p role="alert" id="code-error" class="security-error">{{ $message }}</p>@enderror
        <button class="security-primary" type="submit">{{ $secret ? 'Aktifkan 2FA' : 'Verifikasi dan masuk' }}</button>
    </form>

    <form method="post" action="{{ route('two-factor.cancel') }}" class="security-cancel">
        @csrf
        <button type="submit">{{ $secret ? 'Batalkan aktivasi' : 'Kembali ke halaman masuk' }}</button>
    </form>
</x-security-card>
@endsection
