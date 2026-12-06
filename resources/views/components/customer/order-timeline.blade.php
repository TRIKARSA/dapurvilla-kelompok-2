@props(['order','history'])
@php
    $flow = ['pending','confirmed','processing','ready'];
    if ($order->fulfillment === 'delivery') $flow = [...$flow,'shipped','delivered'];
    $flow = [...$flow,'received','completed'];
    $labels = App\Services\Store::CUSTOMER_STATUSES;
    $events = collect($history)->keyBy('status');
@endphp
@if($order->status === 'cancelled')
    <p class="timeline-cancelled">Pesanan dibatalkan.</p>
@else
    <ol class="order-timeline">
        @foreach($flow as $status)
            @php($event = $events->get($status))
            <li @class(['done' => $event, 'current' => $status === $order->status])>
                <span class="timeline-dot">{{ $event ? '✓' : $loop->iteration }}</span>
                <span class="timeline-text"><strong>{{ $labels[$status] }}</strong>@if($event)<time datetime="{{ \Illuminate\Support\Carbon::parse($event->occurred_at)->toIso8601String() }}">{{ \Illuminate\Support\Carbon::parse($event->occurred_at)->timezone(config('app.timezone'))->format('d M, H:i') }}</time>@endif</span>
            </li>
        @endforeach
    </ol>
@endif
