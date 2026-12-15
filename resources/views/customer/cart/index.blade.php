<x-customer.layout active="cart">
    <x-slot:title>Keranjang Pesanan</x-slot:title>
    <div class="customer-page-heading"><div><h1>Keranjang Pesanan</h1><p>Atur menu, jumlah, dan jadwal sebelum dikirim untuk konfirmasi.</p></div><a href="{{ route('customer.catalog') }}">← Kembali ke katalog</a></div>
    @if(!$cart)<div class="customer-panel empty-state"><p>Keranjang masih kosong.</p><a class="primary-button" href="{{ route('customer.catalog') }}">Pilih menu</a></div>@else
        <div class="cart-layout"><section class="customer-panel"><h2>Menu pilihan</h2>
            @foreach($cart as $key=>$line)<article class="cart-line"><div><strong>{{ $line['item'] }}</strong><small>Paket {{ $key }} · Harga akhir dikonfirmasi admin setelah pesanan masuk.</small></div><form action="{{ route('customer.cart.update',$key) }}" method="post">@csrf @method('put')<label class="quantity-field">Jumlah<input type="number" name="quantity" min="1" max="10000" value="{{ $line['quantity'] }}" required></label><button class="secondary-button" type="submit">Perbarui</button></form><form action="{{ route('customer.cart.remove',$key) }}" method="post">@csrf @method('delete')<button class="text-danger" type="submit">Hapus</button></form></article>@endforeach
        </section>
        <section class="customer-panel"><h2>Detail pemenuhan</h2><p class="muted">Admin akan mengonfirmasi harga dan biaya akhir sebelum pembayaran.</p>
            <form action="{{ route('customer.cart.checkout') }}" method="post">@csrf
                <label class="form-field"><span>Metode pemenuhan</span><select name="fulfillment" id="cart-fulfillment"><option value="pickup" @selected(old('fulfillment', 'pickup') === 'pickup')>Ambil sendiri</option><option value="delivery" @selected(old('fulfillment') === 'delivery')>Diantar</option></select></label>
                <div id="cart-address-field" @if(old('fulfillment') !== 'delivery') hidden @endif><label class="form-field"><span>Alamat pengiriman</span><select name="address_id"><option value="">Gunakan alamat utama</option>@foreach($addresses as $address)<option value="{{ $address->id }}" @selected((string) old('address_id') === (string) $address->id)>{{ $address->label }} · {{ $address->address }}</option>@endforeach</select></label>@if(!$addresses->count() && auth()->user()->primary_address)<p class="muted">{{ auth()->user()->primary_address }}</p>@endif</div>
                <label class="form-field"><span>Jadwal pesanan (opsional)</span><input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" min="{{ now()->timezone(config('app.timezone'))->format('Y-m-d\TH:i') }}"></label>
                <label class="form-field"><span>Catatan untuk pesanan (opsional)</span><textarea name="customer_notes" maxlength="2000" placeholder="Contoh: tanpa sambal, kirim ke resepsionis">{{ old('customer_notes') }}</textarea></label>
                <button class="green-button" type="submit">Ajukan pesanan</button>
            </form>
        </section></div>
        <script>document.getElementById('cart-fulfillment')?.addEventListener('change',e=>{document.getElementById('cart-address-field').hidden=e.target.value!=='delivery'});</script>
    @endif
</x-customer.layout>
