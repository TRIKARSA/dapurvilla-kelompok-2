<x-customer.layout active="notifications">
    <x-slot:title>Notifikasi</x-slot:title>
    <div class="customer-page-heading"><div><h1>Notifikasi</h1><p>Pembaruan pesanan dan pembayaran dari DapurVilla.</p></div>@if(auth()->user()->unreadNotifications()->count())<form action="{{ route('customer.notifications.read-all') }}" method="post">@csrf<button class="secondary-button">Tandai semua dibaca</button></form>@endif</div>
    <section class="customer-panel">
        @forelse($notifications as $notification)
            @php
                $data=$notification->data;
                $orderId=$data['order_id']??null;
                $status=$data['status']??null;
                $title=match($notification->type){
                    'payment_verified'=>'Pembayaran terverifikasi', 'payment_rejected'=>'Bukti pembayaran perlu diperbaiki',
                    'order_status'=>App\Services\Store::CUSTOMER_STATUSES[$status]??'Pembaruan pesanan', default=>'Pembaruan akun',
                };
                $description=match($notification->type){
                    'payment_verified'=>'Pembayaran Anda diverifikasi. Kuitansi pembayaran tersedia di halaman dokumen.',
                    'payment_rejected'=>$data['reason']??'Bukti pembayaran ditolak. Silakan kirim bukti yang benar.',
                    'order_status'=>App\Services\Store::STATUSES[$status][1]??'Status pesanan Anda diperbarui.', default=>'Ada pembaruan untuk akun Anda.',
                };
            @endphp
            <article class="notification-row {{ $notification->read_at?'':'unread' }}"><span class="notification-mark" aria-hidden="true"></span><div><strong>{{ $title }}@if($orderId) · Pesanan #{{ $orderId }}@endif</strong><p>{{ $description }}</p><time>{{ $notification->created_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</time></div><div class="notification-actions">@if($orderId)<a href="{{ route('customer.orders.show',$orderId) }}">Lihat pesanan</a>@endif @if(!$notification->read_at)<form action="{{ route('customer.notifications.read',$notification->id) }}" method="post">@csrf<button class="text-button">Tandai dibaca</button></form>@endif</div></article>
        @empty<div class="empty-state">Belum ada notifikasi.</div>@endforelse
        <div class="pagination-links">{{ $notifications->links() }}</div>
    </section>
</x-customer.layout>
