@props(['order', 'history'])
@php
    $flow = ['pending', 'confirmed', 'processing', 'ready'];
    if ($order->fulfillment === 'delivery') {
        $flow = [...$flow, 'shipped', 'delivered'];
    }
    $flow = [...$flow, 'received', 'completed'];
    $events = collect($history)->keyBy('status');
    if ($order->status === 'cancelled') {
        $flow = [...array_values(array_intersect($flow, $events->keys()->all())), 'cancelled'];
    }
    $labels = App\Services\Store::CUSTOMER_STATUSES;
    $descriptions = App\Services\Store::STATUSES;
@endphp

<ol class="order-timeline" aria-label="Tahapan pesanan">
    @foreach($flow as $status)
        @php
            $event = $events->get($status);
            $timestamp = $event ? \Illuminate\Support\Carbon::parse($event->occurred_at)->timezone(config('app.timezone')) : null;
            $current = $status === $order->status;
            $label = $status === 'ready' ? ($order->fulfillment === 'pickup' ? 'Pesanan Siap Diambil' : 'Pesanan Siap Dikirim') : $labels[$status];
        @endphp
        <li @class(['done' => $event, 'current' => $current]) @if($current) aria-current="step" @endif>
            <span class="timeline-dot" aria-hidden="true">{{ $event && $status !== 'cancelled' ? '✓' : $loop->iteration }}</span>
            <div class="timeline-text">
                <strong>{{ $label }}</strong>
                @if($event || $current)
                    <span>{{ $descriptions[$status][1] }}</span>
                @endif
                @if($timestamp)
                    <time datetime="{{ $timestamp->toIso8601String() }}">{{ $timestamp->locale('id')->translatedFormat('j M Y, H:i') }} WIB</time>
                @endif
            </div>
        </li>
    @endforeach
</ol>
