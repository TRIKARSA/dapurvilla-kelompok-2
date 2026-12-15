@extends('layout')
@section('title', 'Keamanan akun')
@section('content')
<x-security-card title="Keamanan akun" :description="$enabled ? 'Verifikasi dua faktor aktif untuk akun admin Anda.' : 'Tambahkan kode dari aplikasi autentikator sebagai lapisan keamanan saat masuk.'">
    @unless($enabled)
        <form method="post" action="{{ route('admin.two-factor.enroll') }}" class="security-form">
            @csrf
            <button class="security-primary" type="submit">Aktifkan verifikasi dua faktor</button>
        </form>
    @endunless
    <div class="security-cancel"><a href="{{ url('/admin') }}">Kembali ke panel admin</a></div>
</x-security-card>
@endsection
