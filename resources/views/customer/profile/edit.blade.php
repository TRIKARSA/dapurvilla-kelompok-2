<x-customer.layout active="profile">
    <x-slot:title>Profil Saya</x-slot:title>
    <div class="customer-page-heading"><div><h1>Profil Saya</h1><p>Perbarui informasi untuk keperluan pesanan.</p></div></div>
    <div class="profile-edit-layout"><section class="customer-panel profile-edit-card">
        <div class="profile-edit-avatar">@if($user->google_avatar)<img src="{{ $user->google_avatar }}" alt="Foto profil Google" referrerpolicy="no-referrer">@else<span>{{ mb_strtoupper(mb_substr($user->name,0,1)) }}</span>@endif</div>
        <span class="pill {{ $user->hasCompleteCustomerProfile()?'':'pill-warning' }}">{{ $user->hasCompleteCustomerProfile()?'Profil lengkap':'Profil belum lengkap' }}</span>
        <p class="privacy-note">Status ini menunjukkan kelengkapan data pelanggan, bukan verifikasi identitas.</p>
    </section><section class="customer-panel"><h2>Informasi akun</h2><form action="{{ route('customer.profile.update') }}" method="post">@csrf @method('put')
        <label class="form-field"><span>Nama lengkap</span><input name="name" value="{{ old('name',$user->name) }}" maxlength="120" required autocomplete="name"></label>
        <label class="form-field"><span>Email akun</span><input value="{{ $user->email }}" readonly aria-describedby="email-note"><small id="email-note" class="muted">Email akun Google tidak dapat diubah di sini.</small></label>
        <label class="form-field"><span>Nomor HP</span><input name="phone" type="tel" value="{{ old('phone',$user->phone) }}" maxlength="40" required autocomplete="tel"></label>
        <label class="form-field"><span>Alamat utama</span><textarea name="primary_address" maxlength="700" autocomplete="street-address">{{ old('primary_address',$user->primary_address) }}</textarea><small class="muted">Kelola alamat tambahan di halaman <a href="{{ route('customer.addresses.index') }}">Alamat Saya</a>.</small></label>
        <button class="green-button" type="submit">Simpan perubahan</button>
    </form></section></div>
</x-customer.layout>
