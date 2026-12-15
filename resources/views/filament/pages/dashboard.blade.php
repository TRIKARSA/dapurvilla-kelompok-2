<x-filament-panels::page>
    @php
        $ordersUrl = \App\Filament\Resources\OrderResource::getUrl();
        $income = $cashflow->sum('in');
        $refunds = $cashflow->sum('out');
        $maximum = max(1, $cashflow->max('in'), $cashflow->max('out'));
        $money = fn ($value) => 'Rp'.number_format($value,0,',','.');
        $dashboardUrl = \App\Filament\Pages\Dashboard::getUrl();
    @endphp

    <div class="space-y-5">
        <section aria-label="Antrean masuk" class="grid gap-2.5 sm:grid-cols-2">
            <a href="{{ \App\Filament\Resources\OrderResource::getUrl(parameters: ['tab' => 'pending']) }}" class="admin-inbox-link">
                <span class="admin-inbox-icon"><x-filament::icon icon="heroicon-o-clipboard-document-check" class="size-5"/></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Konfirmasi pesanan</span>
                    <span class="block text-xs text-[#625d54]">{{ $pendingOrders }} menunggu konfirmasi</span>
                </span>
                <x-filament::icon icon="heroicon-o-chevron-right" aria-hidden="true" class="size-4 shrink-0"/>
            </a>
            <a href="{{ \App\Filament\Resources\PaymentResource::getUrl(parameters: ['tab' => 'pending']) }}" class="admin-inbox-link">
                <span class="admin-inbox-icon"><x-filament::icon icon="heroicon-o-credit-card" class="size-5"/></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Verifikasi pembayaran</span>
                    <span class="block text-xs text-[#625d54]">{{ $pendingPayments }} menunggu verifikasi</span>
                </span>
                <x-filament::icon icon="heroicon-o-chevron-right" aria-hidden="true" class="size-4 shrink-0"/>
            </a>
        </section>

        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 rounded-xl border border-[#e1dacf] bg-white p-3 sm:p-4 md:grid-cols-4">
            @foreach($metrics as $label => $value)
                <div class="min-w-0 px-2 py-1">
                    <dt class="text-sm text-[#625d54]">{{ $label }}</dt>
                    <dd class="mt-1 break-words text-2xl font-semibold tracking-tight text-[#25261f] tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <section class="admin-panel" aria-labelledby="cashflow-title">
            <div class="admin-panel-header border-b border-stone-200">
                <div><h2 id="cashflow-title">Arus kas pesanan</h2><p class="text-sm text-stone-600">Pembayaran terverifikasi dan dana dikembalikan.</p></div>
                <div class="flex gap-2" aria-label="Rentang arus kas">
                    @foreach([7, 30] as $period)
                        <a @class(['rounded-md border border-stone-300 px-3 py-2 text-sm font-semibold', 'bg-[#354b37] text-white' => $period === $days])
                            @if($period === $days) aria-current="true" @endif href="{{ $dashboardUrl }}?period={{ $period }}">{{ $period }} hari</a>
                    @endforeach
                </div>
            </div>
            <dl class="grid grid-cols-1 gap-2 px-4 pt-4 min-[480px]:grid-cols-3">
                <div class="rounded-md bg-[#edf3e9] p-3"><dt class="text-sm text-stone-600">Masuk</dt><dd class="break-words text-lg font-bold tabular-nums">{{ $money($income) }}</dd></div>
                <div class="rounded-md bg-[#f7ece5] p-3"><dt class="text-sm text-stone-600">Pengembalian</dt><dd class="break-words text-lg font-bold tabular-nums">{{ $money($refunds) }}</dd></div>
                <div class="rounded-md bg-[#f3efe5] p-3"><dt class="text-sm text-stone-600">Bersih</dt><dd class="break-words text-lg font-bold tabular-nums">{{ $money($income - $refunds) }}</dd></div>
            </dl>
                @if(!$income && !$refunds)
                    <p class="px-4 pt-4 text-sm text-stone-600">Belum ada arus kas pada periode ini.</p>
                @endif
                <div class="flex flex-wrap gap-4 px-4 pt-3 text-xs font-medium text-stone-700">
                    <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-sm bg-[#476541]" aria-hidden="true"></span>Masuk</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-sm bg-[#a65c39]" aria-hidden="true"></span>Pengembalian</span>
                </div>
                <div class="overflow-x-auto px-4 py-4" tabindex="0" aria-label="Grafik arus kas harian">
                    <div class="flex gap-2" style="min-width:{{ $days * 48 }}px">
                        @foreach($cashflow as $day)
                            <div class="min-w-10 flex-1 text-center">
                                <div class="flex h-28 items-end justify-center gap-1 border-b border-stone-400 bg-stone-50" aria-hidden="true">
                                    <span class="w-3 rounded-t bg-[#476541]" style="height: {{ $day['in']/$maximum*100 }}%"></span>
                                    <span class="w-3 rounded-t bg-[#a65c39]" style="height: {{ $day['out']/$maximum*100 }}%"></span>
                                </div>
                                <span class="mt-1 block whitespace-nowrap text-xs text-stone-600">{{ $day['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <details class="mx-4 mb-4 text-sm">
                    <summary class="cursor-pointer font-semibold">Rincian per hari</summary>
                    <div class="mt-2 overflow-x-auto"><table class="w-full text-left">
                        <thead><tr><th scope="col">Tanggal</th><th scope="col">Masuk</th><th scope="col">Pengembalian</th></tr></thead>
                        <tbody>@foreach($cashflow as $day)<tr class="border-t border-stone-200"><td>{{ $day['label'] }}</td><td>{{ $money($day['in']) }}</td><td>{{ $money($day['out']) }}</td></tr>@endforeach</tbody>
                    </table></div>
                </details>

        </section>


        <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(17rem,.48fr)]">
            <section class="admin-panel min-w-0">
                <div class="admin-panel-header">
                    <h2>Pesanan Terbaru</h2>
                    <a class="admin-text-link" href="{{ $ordersUrl }}">Semua pesanan</a>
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
                                            <a href="{{ $order->public_id ? \App\Filament\Resources\OrderResource::getUrl('view', ['record' => $order]) : $ordersUrl }}" class="font-bold text-[#351a09] hover:underline">{{ $order->customer?->name }}</a><small class="block break-all text-stone-600">{{ $order->public_id }}</small>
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
                <section class="admin-panel">
                    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 px-4 py-3.5">
                        <h2 class="text-sm font-semibold">Jadwal Produksi Hari Ini</h2>
                        <span class="text-xs text-stone-600">WIB</span>
                    </div>
                    <ul class="divide-y divide-stone-200 border-t border-stone-200">
                        @forelse($schedule as $order)
                            <li class="grid grid-cols-[3.25rem_minmax(0,1fr)] gap-2 px-4 py-3 text-sm">
                                <time class="font-semibold text-[#425c38] tabular-nums" datetime="{{ $order->scheduled_at->toIso8601String() }}">{{ $order->scheduled_at->timezone(config('app.timezone'))->format('H:i') }}</time>
                                <div>
                                    <a class="break-words font-semibold hover:underline" href="{{ $order->public_id ? \App\Filament\Resources\OrderResource::getUrl('view', ['record' => $order]) : $ordersUrl }}">{{ $order->item }}</a>
                                    <p class="mt-1 text-xs text-stone-600">{{ $order->quantity }} porsi · {{ $order->fulfillment === 'delivery' ? 'Diantar' : 'Ambil sendiri' }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="px-4 py-4 text-sm text-stone-600">Tidak ada pesanan terkonfirmasi untuk hari ini.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    </div>
</x-filament-panels::page>
