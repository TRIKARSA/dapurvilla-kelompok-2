<x-customer.layout active="calculator">
    <x-slot:title>Kalkulator anggaran</x-slot:title>
    <header class="customer-page-heading">
        <div><h1>Kalkulator anggaran</h1><p>Hitung perkiraan biaya menu berdasarkan jumlah porsi.</p></div>
        <a class="secondary-button" href="{{ route('customer.catalog') }}">Lihat katalog</a>
    </header>

    <section class="customer-panel grid items-start gap-4 md:grid-cols-2" aria-label="Estimasi biaya menu">
        <div>
            <label class="form-field">
                <span>Paket menu</span>
                <select id="budget-package">
                    @foreach(\App\Models\Menu::catalog() as $key => $package)
                        <option value="{{ $package['price'] }}">{{ $package['category'] }} · {{ $key }} — {{ $package['price'] === null ? 'Harga perlu dikonfirmasi' : 'Rp '.number_format($package['price'], 0, ',', '.').'/porsi' }}</option>
                    @endforeach
                </select>
            </label>
            <label class="form-field"><span>Jumlah porsi</span><input id="budget-quantity" type="number" min="1" max="10000" value="50" required></label>
        </div>
        <div class="budget-result rounded-lg" role="status">
            <span>Estimasi subtotal menu</span>
            <strong id="budget-total" class="tabular-nums">—</strong>
            <small>Admin mengonfirmasi biaya antar dan penyesuaian harga saat meninjau pesanan.</small>
        </div>
    </section>
    <script>
        (() => {
            const menu = document.getElementById('budget-package');
            const quantity = document.getElementById('budget-quantity');
            const total = document.getElementById('budget-total');
            const update = () => {
                if (!quantity.validity.valid) {
                    total.textContent = 'Isi 1–10.000 porsi';
                } else if (menu.value === '') {
                    total.textContent = 'Harga perlu dikonfirmasi';
                } else {
                    total.textContent = 'Rp ' + (Number(menu.value) * quantity.valueAsNumber).toLocaleString('id-ID');
                }
            };
            menu.addEventListener('change', update);
            quantity.addEventListener('input', update);
            update();
        })();
    </script>
</x-customer.layout>
