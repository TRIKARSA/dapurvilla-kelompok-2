<x-filament-panels::page>
    @php
        $ordersUrl = \App\Filament\Resources\OrderResource::getUrl();
        $paymentsUrl = \App\Filament\Resources\PaymentResource::getUrl();
        $weeklyTotal = $sales->sum('amount');
        $maximum = max(1, $sales->max('amount'));
    @endphp

    <div class="space-y-5">
        <section aria-label="Antrean masuk" class="grid gap-2.5 sm:grid-cols-2">
            <a href="{{ \App\Filament\Resources\OrderResource::getUrl(parameters: ['tab' => 'pending']) }}" class="admin-inbox-link">
                <span class="admin-inbox-icon"><x-filament::icon icon="heroicon-o-clipboard-document-check" class="size-5"/></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Konfirmasi pesanan</span>
                    <span class="block text-xs text-[#625d54]">{{ $pendingOrders }} menunggu konfirmasi</span>
                </span>
                <span aria-hidden="true" class="text-lg">→</span>
            </a>
            <a href="{{ \App\Filament\Resources\PaymentResource::getUrl(parameters: ['tab' => 'pending']) }}" class="admin-inbox-link">
                <span class="admin-inbox-icon"><x-filament::icon icon="heroicon-o-credit-card" class="size-5"/></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Verifikasi pembayaran</span>
                    <span class="block text-xs text-[#625d54]">{{ $pendingPayments }} menunggu verifikasi</span>
                </span>
                <span aria-hidden="true" class="text-lg">→</span>
            </a>
        </section>

        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 border-b border-[#ded7cb] px-1 pb-5 md:grid-cols-4">
            @foreach($metrics as $label => $value)
                <div class="min-w-0">
                    <dt class="text-sm text-[#625d54]">{{ $label }}</dt>
                    <dd class="mt-1 break-words text-2xl font-semibold tracking-tight text-[#25261f] tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(17rem,.48fr)]">
            <section class="admin-panel min-w-0">
                <div class="admin-panel-header">
                    <h2>Pesanan Terbaru</h2>
                    <a class="admin-text-link" href="{{ $ordersUrl }}">Semua pesanan →</a>
                </div>
                @if($orders->isEmpty())
                    <p class="px-5 py-7 text-sm text-[#6d5c4b]">Belum ada pesanan masuk.</p>
                @else
                    <div>
                        <table class="block w-full text-left text-sm sm:table">
                            <thead class="sr-only border-y border-[#e5dbcb] bg-[#f6f0e6] text-xs text-[#6d5c4b] sm:not-sr-only">
                                <tr><th scope="col" class="px-5 py-2.5">Pesanan</th><th scope="col" class="px-3 py-2.5">Status</th><th scope="col" class="px-5 py-2.5 text-right">Total</th></tr>
                            </thead>
                            <tbody class="block divide-y divide-[#ebe2d5] border-t border-[#ebe2d5] sm:table-row-group sm:border-t-0">
                                @foreach($orders as $order)
                                    <tr class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-3 px-4 py-3 sm:table-row">
                                        <td class="row-span-2 sm:px-5 sm:py-3">
                                            <a href="{{ \App\Filament\Resources\OrderResource::getUrl(parameters: ['search' => '#'.$order->id]) }}" class="font-bold text-[#351a09] hover:underline">#{{ $order->id }} · {{ $order->customer?->name }}</a>
                                            <span class="mt-1 block text-xs text-[#6d5c4b]">{{ $order->item }} · {{ $order->quantity }} porsi</span>
                                        </td>
                                        <td class="col-start-2 row-start-2 mt-1 max-w-32 text-right text-xs sm:mt-0 sm:max-w-none sm:px-3 sm:py-3 sm:text-left sm:text-sm"><span class="inline-flex items-baseline gap-1.5"><i aria-hidden="true" @class(['size-1.5 shrink-0 rounded-full', 'bg-[#a46f2a]' => $order->status === 'pending', 'bg-[#7c7a75]' => $order->status === 'cancelled', 'bg-[#597144]' => !in_array($order->status, ['pending', 'cancelled'], true)])></i>{{ \App\Services\Store::STATUSES[$order->status][0] }}</span></td>
                                        <td class="col-start-2 row-start-1 text-right whitespace-nowrap tabular-nums sm:px-5 sm:py-3">{{ $order->total === null ? '—' : 'Rp'.number_format($order->total, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <div class="min-w-0 space-y-5">
                <section class="overflow-hidden rounded-md bg-[#283429] text-[#fff9ef]">
                    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 px-4 py-3.5">
                        <h2 class="text-sm font-semibold">Jadwal Produksi Hari Ini</h2>
                        <span class="text-xs text-[#d3ddc3]">WIB</span>
                    </div>
                    <ul class="divide-y divide-[#51614f] border-t border-[#51614f]">
                        @forelse($schedule as $order)
                            <li class="grid grid-cols-[3.25rem_minmax(0,1fr)] gap-2 px-4 py-3 text-sm">
                                <time class="font-semibold text-[#e1e8d3] tabular-nums" datetime="{{ $order->scheduled_at->toIso8601String() }}">{{ $order->scheduled_at->timezone(config('app.timezone'))->format('H:i') }}</time>
                                <div>
                                    <a class="break-words font-semibold hover:underline" href="{{ \App\Filament\Resources\OrderResource::getUrl(parameters: ['search' => '#'.$order->id]) }}">{{ $order->item }}</a>
                                    <p class="mt-1 text-xs text-[#d3ddc3]">{{ $order->quantity }} porsi · {{ $order->fulfillment === 'delivery' ? 'Diantar' : 'Ambil sendiri' }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="px-4 py-4 text-sm text-[#d3ddc3]">Tidak ada pesanan terkonfirmasi untuk hari ini.</li>
                        @endforelse
                    </ul>
                </section>

                <section class="admin-panel">
                    <div class="admin-panel-header"><h2>Rekap pembayaran</h2><a class="admin-text-link" href="{{ $paymentsUrl }}">Rincian →</a></div>
                    <div class="border-t border-[#e7e0d4] px-4 py-3.5">
                        <p class="text-2xl font-semibold tracking-tight text-[#25261f] tabular-nums">Rp{{ number_format($weeklyTotal, 0, ',', '.') }}</p>
                        <p class="mt-1 text-xs text-[#625d54]">Terverifikasi dalam 7 hari terakhir</p>
                        @if($weeklyTotal > 0)
                            <dl class="mt-3 grid grid-cols-7 gap-1.5">
                                @foreach($sales as $day)
                                    <div class="flex min-w-0 flex-col-reverse items-center gap-1.5" title="{{ $day['label'] }}: Rp{{ number_format($day['amount'], 0, ',', '.') }}">
                                        <dt class="text-center text-[10px] leading-tight text-[#625d54]">{{ $day['label'] }}</dt>
                                        <dd class="relative h-12 w-full border-b border-[#ded7cb]"><span class="absolute inset-x-0 bottom-0 bg-[#54715a]" style="height: {{ $day['amount'] / $maximum * 100 }}%" aria-hidden="true"></span><span class="sr-only">Rp{{ number_format($day['amount'], 0, ',', '.') }}</span></dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-filament-panels::page>
