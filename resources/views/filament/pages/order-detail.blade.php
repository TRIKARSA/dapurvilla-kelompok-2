<x-filament-panels::page>
    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
        <div class="min-w-0 space-y-5">
            <x-filament::section>
                <x-slot:heading>Rincian pesanan</x-slot:heading>
                <p class="text-lg font-semibold text-[#352219]">{{ $order->item }}</p>
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-stone-600">Pelanggan</dt><dd>{{ $order->customer?->name }} · {{ $order->customer?->phone }}</dd></div>
                    <div><dt class="text-stone-600">Jumlah</dt><dd>{{ $order->quantity }} porsi</dd></div>
                    <div><dt class="text-stone-600">Pemenuhan</dt><dd>{{ $order->fulfillment === 'delivery' ? 'Diantar' : 'Ambil sendiri' }}</dd></div>
                    <div><dt class="text-stone-600">Jadwal</dt><dd>{{ $order->scheduled_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'Belum dijadwalkan' }}</dd></div>
                    @if($order->address)
                        <div class="sm:col-span-2"><dt class="text-stone-600">Alamat pengiriman</dt><dd>{{ $order->address }}</dd></div>
                    @endif
                    @if($order->customer_notes)
                        <div class="sm:col-span-2"><dt class="text-stone-600">Catatan pelanggan</dt><dd>{{ $order->customer_notes }}</dd></div>
                    @endif
                </dl>
            </x-filament::section>
            <x-filament::section>
                <x-slot:heading>Riwayat status</x-slot:heading>
                <ol class="space-y-4 border-s border-stone-300 ps-4 text-sm">
                    @foreach($history as $event)
                        @php $occurred = \Illuminate\Support\Carbon::parse($event->occurred_at)->timezone(config('app.timezone')); @endphp
                        <li>
                            <p class="font-semibold">{{ \App\Services\Store::STATUSES[$event->status][0] }}</p>
                            <time class="text-stone-600" datetime="{{ $occurred->toIso8601String() }}">{{ $occurred->format('d M Y, H:i:s') }}</time>
                        </li>
                    @endforeach
                </ol>
            </x-filament::section>
        </div>
        <div class="min-w-0 space-y-5">
            <x-filament::section>
                <x-slot:heading>Pembayaran</x-slot:heading>
                <p class="font-semibold">{{ $order->total === null ? 'Harga menunggu konfirmasi' : 'Rp'.number_format($order->total, 0, ',', '.') }}</p>
                <p class="text-sm text-stone-600">{{ \App\Services\Store::PAYMENTS[$order->payment_status] }}</p>
                @if($refund)<p class="mt-3 text-sm">Pengembalian dana · Rp{{ number_format($refund->amount, 0, ',', '.') }}</p>@endif
                @forelse($payments as $payment)
                    <div class="mt-3 border-t border-stone-200 pt-3 text-sm">
                        <p>Rp{{ number_format($payment->amount, 0, ',', '.') }} · {{ $payment->method }}</p>
                        <p class="text-stone-600">{{ $payment->verified_at ? 'Terverifikasi' : ($payment->rejection_reason ? 'Ditolak' : 'Menunggu verifikasi') }}</p>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-stone-600">Belum ada pembayaran.</p>
                @endforelse
            </x-filament::section>
            <x-filament::section>
                <x-slot:heading>Dokumen transaksi</x-slot:heading>
                @forelse($documents as $document)
                    <div class="mb-3 border-b border-stone-200 pb-3 last:mb-0 last:border-b-0 last:pb-0">
                        <p class="mb-1 text-sm font-semibold">{{ \App\Models\Document::LABELS[$document->kind] }} #{{ $document->id }}</p>
                        <div class="flex flex-wrap gap-3">
                            @foreach(['preview' => 'Pratinjau', 'pdf' => 'PDF', '58' => '58 mm', '80' => '80 mm'] as $format => $label)
                                <a class="admin-text-link" href="{{ route('admin.documents.show', [$document, $format]) }}">{{ $label }}</a>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-stone-600">Belum ada dokumen.</p>
                @endforelse
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
