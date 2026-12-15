<x-customer.layout active="profile">
    <x-slot:title>Profil Saya</x-slot:title>
    <div class="customer-page-heading"><div><h1>Profil Saya</h1><p>Perbarui informasi untuk keperluan pesanan.</p></div></div>
    <div class="profile-edit-layout"><section class="customer-panel profile-edit-card">
        <div class="profile-edit-avatar">@if($user->google_avatar)<img src="{{ $user->google_avatar }}" alt="Foto profil Google" referrerpolicy="no-referrer">@else<span>{{ mb_strtoupper(mb_substr($user->name,0,1)) }}</span>@endif</div>
        <span class="pill {{ $user->hasCompleteCustomerProfile()?'':'pill-warning' }}">{{ $user->hasCompleteCustomerProfile()?'Profil lengkap':'Profil belum lengkap' }}</span>
        <p class="privacy-note">Status ini menunjukkan kelengkapan data pelanggan, bukan verifikasi identitas.</p>
    </section><section class="customer-panel"><h2>Informasi akun</h2><form action="{{ route('customer.profile.update') }}" method="post">@csrf @method('put')
        <label class="form-field"><span>Nama lengkap</span><input name="name" value="{{ old('name',$user->name) }}" maxlength="120" required autocomplete="name"></label>
        <label class="form-field"><span>Nomor HP</span><input name="phone" type="tel" value="{{ old('phone',$user->phone) }}" maxlength="40" required autocomplete="tel"></label>
        @if(!$user->primary_address)
            <label class="form-field"><span>Alamat pertama</span><textarea name="primary_address" maxlength="700" autocomplete="street-address">{{ old('primary_address') }}</textarea></label>
        @else
            <p class="my-3"><a href="{{ route('customer.addresses.index') }}">Kelola alamat pengiriman</a></p>
        @endif
        <button class="green-button" type="submit">Simpan perubahan</button>
    </form></section></div>
    <section class="customer-panel">
        <h2>Email dan kata sandi</h2>
        @if($user->google_id)
            <p class="muted">{{ $user->email }} · Terhubung dengan Google</p>
            <p class="mt-2">Kelola email dan kata sandi melalui akun Google Anda.</p>
        @else
            <form action="{{ route('customer.profile.credentials') }}" method="post">
                @csrf @method('put')
                <label class="form-field"><span>Email akun</span><input name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email"></label>
                <label class="form-field"><span>Kata sandi saat ini</span><input name="current_password" type="password" required autocomplete="current-password"></label>
                <div class="form-two-columns">
                    <label class="form-field"><span>Kata sandi baru (opsional)</span><input name="password" type="password" minlength="12" autocomplete="new-password"></label>
                    <label class="form-field"><span>Konfirmasi kata sandi baru</span><input name="password_confirmation" type="password" autocomplete="new-password"></label>
                </div>
                <button class="green-button" type="submit">Simpan informasi masuk</button>
            </form>
        @endif
    </section>
    <section class="customer-panel">
        <h2>Verifikasi dua faktor</h2>
        @if($user->two_factor_secret)
            <p class="muted">Aktif. Gunakan aplikasi autentikator atau kode pemulihan saat masuk.</p>
        @else
            <p class="muted">Tambahkan kode dari aplikasi autentikator saat masuk.</p>
            <form action="{{ route('two-factor.enroll') }}" method="post">
                @csrf
                <button class="green-button" type="submit">Aktifkan verifikasi dua faktor</button>
            </form>
        @endif
    </section>
</x-customer.layout>
