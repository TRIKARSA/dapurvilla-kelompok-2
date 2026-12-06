<x-customer.layout active="orders">
    <x-slot:title>Pesanan Saya</x-slot:title>
    <div class="customer-page-heading"><div><h1>Pesanan Saya</h1><p>Cari, saring, dan lihat perkembangan pesanan Anda.</p></div><a class="primary-button" href="{{ route('customer.catalog') }}">Pesan menu →</a></div>
    <section class="customer-panel">@livewire('customer.orders-table')</section>
</x-customer.layout>
