@extends('layout')
@section('title', 'Kode pemulihan')
@section('content')
<x-security-card title="Simpan kode pemulihan" description="Kode ini ditampilkan sekali. Simpan di tempat aman agar Anda tetap bisa masuk jika kehilangan akses ke aplikasi autentikator. Setiap kode hanya berlaku satu kali." icon="heroicon-o-key">
    <ul class="security-recovery">
        @foreach($codes as $code)
            <li><code>{{ $code }}</code></li>
        @endforeach
    </ul>
    <a class="security-primary" href="{{ $nextUrl }}">Lanjut ke akun</a>
</x-security-card>
@endsection
