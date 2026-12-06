@extends('layout')
@section('title','Lengkapi profil pelanggan')
@section('content')
<section class="account"><h1>Lengkapi profil pelanggan</h1>
<p>Nama lengkap, nomor telepon, dan alamat utama diperlukan sebelum membuat pesanan.</p>
<form method="post" action="{{ route('profile.update') }}">@csrf @method('put')
<label>Nama lengkap<input name="name" required maxlength="120" autocomplete="name" value="{{ old('name',$user->name) }}"></label>
<label>Nomor telepon<input name="phone" required maxlength="40" autocomplete="tel" value="{{ old('phone',$user->phone) }}"></label>
<label>Alamat utama<textarea name="primary_address" required maxlength="500" autocomplete="street-address">{{ old('primary_address',$user->primary_address) }}</textarea></label>
<button>Simpan profil</button></form></section>
@endsection
