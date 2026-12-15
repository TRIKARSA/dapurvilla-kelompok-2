<div class="orders-livewire">
    <div class="order-filters">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari UUID atau menu…" aria-label="Cari pesanan">
        <select wire:model.live="segment" aria-label="Kelompok pesanan">
            <option value="all">Semua pesanan</option><option value="active">Pesanan aktif</option><option value="upcoming">Akan datang</option><option value="completed">Selesai</option><option value="cancelled">Dibatalkan</option>
        </select>
        <select wire:model.live="status" aria-label="Status pesanan"><option value="">Semua status</option>@foreach(App\Services\Store::STATUSES as $key=>$label)<option value="{{ $key }}">{{ $label[0] }}</option>@endforeach</select>
        <label>Dari <input type="date" wire:model.live="dateFrom" aria-label="Tanggal mulai"></label>
        <label>Sampai <input type="date" wire:model.live="dateTo" aria-label="Tanggal akhir"></label>
    </div>
    <div wire:loading class="loading-note">Memuat pesanan…</div>
    @if($orders->count())
        <div class="responsive-table">
            <table class="customer-table"><thead><tr><th>Pesanan</th><th>Jadwal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
            @foreach($orders as $order)
                <tr wire:key="order-{{ $order->id }}">
                    <td data-label="Pesanan"><div class="min-w-0"><strong>{{ $order->item }}</strong><small class="break-all">{{ $order->public_id }}</small><small>{{ $order->quantity }} porsi · {{ $order->fulfillment==='pickup' ? 'Ambil sendiri' : 'Diantar' }}</small></div></td>
                    <td data-label="Jadwal">{{ $order->scheduled_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'Belum dijadwalkan' }}</td>
                    <td data-label="Total">{{ $order->customerPriceLabel($order->total) }}</td>
                    <td data-label="Status"><span class="pill {{ in_array($order->status,['cancelled','pending'])?'pill-neutral':'' }}">{{ App\Services\Store::STATUSES[$order->status][0] }}</span></td>
                    <td data-label="Aksi"><div class="table-actions">@if($order->public_id)<a href="{{ route('customer.orders.show',$order) }}">Detail</a><form method="post" action="{{ route('customer.orders.repeat', $order) }}">@csrf<button type="submit" class="text-button">Pesan lagi</button></form>@else<span class="muted">Detail belum tersedia</span>@endif</div></td>
                </tr>
            @endforeach
            </tbody></table>
        </div>
        <div class="pagination-links">{{ $orders->links() }}</div>
    @else
        <div class="empty-state">Tidak ada pesanan untuk filter ini.</div>
    @endif
</div>
