<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    @php
        $title = App\Models\Document::LABELS[$doc->kind];
        $prefix = match ($doc->kind) {
            'invoice' => 'INV',
            'payment_receipt' => 'KWT',
            'paid_receipt' => 'LNS',
        };
        $documentNumber = 'DV-'.$prefix.'-'.str_pad((string) $doc->id, 6, '0', STR_PAD_LEFT);
        $thermal = in_array($format, ['58', '80'], true);
        $width = $format === '58' ? '48mm' : '70mm';
        $money = fn ($value) => 'Rp '.number_format((int) $value, 0, ',', '.');
        $date = fn ($value) => \Illuminate\Support\Carbon::parse($value)->timezone(config('app.timezone'))->format('d/m/Y H:i');
        $issued = $doc->issued_at->copy()->timezone(config('app.timezone'));
        $payments = collect($s['payments'])->filter(fn ($payment) => $doc->kind !== 'payment_receipt' || $payment['id'] == $doc->payment_id);
    @endphp
    <title>{{ $title }} · {{ $documentNumber }}</title>
    <style>
        @page { @if(!$thermal) size: A4; margin: 15mm; @else margin: 0; @endif }
        * { box-sizing: border-box; }
        body { margin: 0; color: #28241d; background: white; font: 10pt/1.45 "DejaVu Sans", sans-serif; }
        h1, h2, p { margin: 0; }
        h1 { font-size: 24pt; line-height: 1.18; }
        h2 { font-size: 11pt; margin-bottom: 2mm; page-break-after: avoid; }
        p + p { margin-top: 1mm; }
        .sheet { width: 100%; margin: auto; }
        .identity { border-collapse: collapse; width: 100%; border-bottom: 1pt solid #857a69; }
        .identity td { padding: 0 0 3mm; vertical-align: middle; }
        .logo { width: 19mm; height: 19mm; }
        .brand { font-size: 15pt; }
        .intro { margin: 6mm 0; page-break-inside: avoid; }
        .document-meta { width: 100%; table-layout: fixed; border-collapse: collapse; margin-top: 3mm; font-size: 9pt; }
        .document-meta th, .document-meta td { padding: .7mm 0; vertical-align: top; text-align: left; }
        .document-meta th { padding-right: 2mm; color: #534a40; font-weight: normal; }
        .document-meta td { font-variant-numeric: tabular-nums; }
        .document-number { font-weight: bold; letter-spacing: .035em; white-space: nowrap; }
        .muted { color: #534a40; font-size: .88em; }
        .customer { margin: 3mm 0 4mm; }
        .wrap { overflow-wrap: anywhere; word-wrap: break-word; }
        .detail, .amounts { border-collapse: collapse; table-layout: fixed; width: 100%; }
        .detail th, .detail td, .amounts th, .amounts td { text-align: left; padding: 2mm 1.5mm; vertical-align: top; border-bottom: .5pt solid #bbb2a5; }
        .detail th { background: #f4efe7; }
        .detail .right, .amounts .right { text-align: right; font-variant-numeric: tabular-nums; }
        .totals { width: 60%; margin: 4mm 0 4mm auto; }
        .amounts .balance th, .amounts .balance td { border-top: 1pt solid #857a69; border-bottom: 0; font-weight: bold; }
        .payment { border-top: .5pt solid #bbb2a5; padding: 2mm 0; page-break-inside: avoid; }
        .payment p { margin: .5mm 0; }
        .print-controls { padding: 12px 16px; font: 14px/1.5 system-ui, sans-serif; }
        .print-controls button { background: #402919; color: white; padding: 9px 14px; border: 0; border-radius: 5px; cursor: pointer; }
        .print-controls p { margin-top: 7px; }
        @if(!$thermal && $format === 'preview')
        @media screen {
            body { background: #f3eee4; }
            .print-controls, .sheet { max-width: 210mm; margin: 12px auto; }
            .sheet { background: white; padding: clamp(12px, 4vw, 40px); }
        }
        @media screen and (max-width: 480px) {
            h1 { font-size: 20pt; }
        }
        @endif
        @if($thermal)
        body { color: black; font-size: 9pt; line-height: 1.25; }
        .sheet { width: {{ $width }}; max-width: 100%; padding: 2mm 0 4mm; }
        .identity td { padding-bottom: 2mm; }
        .logo { width: 12mm; height: 12mm; }
        .brand { font-size: 10pt; }
        h1 { font-size: 13pt; }
        h2 { font-size: 9pt; }
        .intro { margin: 3mm 0 2mm; padding-bottom: 2mm; border-bottom: .5pt solid #777; }
        .document-meta { margin-top: 1.5mm; font-size: 8pt; }
        .document-meta th { padding-right: 1mm; color: black; }
        .document-number { letter-spacing: 0; }
        .document-meta th, .document-meta td { padding-top: .4mm; padding-bottom: .4mm; }
        .customer { margin: 2mm 0; }
        .totals { width: 100%; margin: 2mm 0; }
        .detail th, .detail td, .amounts th, .amounts td { padding: 1mm 0; border-color: #777; background: white; }
        .detail th { display: none; }
        .amounts th { width: 44%; }
        .amounts .right { padding-left: 1.5mm; }
        .payment { padding: 1mm 0; }
        .muted { color: black; font-size: 8pt; }
        @endif
        @media print { .print-controls { display: none; } }
    </style>
</head>
<body>
    @if($format !== 'pdf')
        <div class="print-controls">
            <button type="button" onclick="window.print()">{{ $thermal ? 'Cetak '.$format.' mm' : 'Cetak A4' }}</button>
            @if($thermal)<p>Pilih kertas {{ $format }} mm, skala 100%, dan nonaktifkan header serta footer browser.</p>@endif
        </div>
    @endif
    <article class="sheet">
        <table class="identity" role="presentation">
            <tr><td style="width:{{ $thermal ? '15mm' : '24mm' }}"><img class="logo" src="{{ $format === 'pdf' ? public_path('images/dapur-villa/logo.png') : asset('images/dapur-villa/logo.png') }}" alt=""></td>
            <td><strong class="brand">{{ $s['seller'] }}</strong><p class="muted">Katering rumahan · Gresik</p></td></tr>
        </table>

        <header class="intro">
            <h1>{{ $title }}</h1>
            <table class="document-meta" aria-label="Identitas dokumen">
                <tr><th scope="row" style="width:{{ $thermal ? '29%' : '26%' }}">{{ $thermal ? 'Nomor' : 'Nomor dokumen' }}</th><td class="document-number">{{ $documentNumber }}</td></tr>
                <tr><th scope="row">{{ $thermal ? 'Terbit' : 'Tanggal terbit' }}</th><td><time datetime="{{ $issued->toIso8601String() }}">{{ $issued->format('d/m/Y H:i T') }}</time></td></tr>
                @if($doc->order->public_id)
                    <tr><th scope="row">Pesanan</th><td class="wrap">{{ $doc->order->public_id }}</td></tr>
                @endif
            </table>
        </header>

        <section class="customer">
            <h2>{{ $s['fulfillment'] === 'delivery' ? 'Pelanggan dan pengiriman' : 'Pelanggan' }}</h2>
            <p><strong>{{ $s['customer']['name'] }}</strong></p>
            @unless($thermal)<p class="wrap">{{ $s['customer']['email'] }}</p>@endunless
            @if($s['fulfillment'] === 'delivery')
                @if(!empty($s['recipient_name']) || !empty($s['recipient_phone']))<p>{{ $s['recipient_name'] ?? '' }} {{ $s['recipient_phone'] ?? '' }}</p>@endif
                <p class="wrap">{{ $s['address'] }}</p>
            @else
                <p>Ambil sendiri</p>
            @endif
            @if(!empty($s['scheduled_at']))<p>Jadwal {{ $date($s['scheduled_at']) }}</p>@endif
        </section>

        @if($thermal)
            <h2>Rincian pesanan</h2>
            <p class="wrap">{{ $s['item'] }}</p>
            <p>{{ $s['quantity'] }} × {{ $money($s['unit_price']) }}</p>
        @else
            <table class="detail">
                <thead><tr><th scope="col" style="width:48%">Menu</th><th scope="col" style="width:9%">Porsi</th><th scope="col" class="right" style="width:20%">Harga satuan</th><th scope="col" class="right" style="width:23%">Subtotal</th></tr></thead>
                <tbody><tr><td class="wrap">{{ $s['item'] }}</td><td>{{ $s['quantity'] }}</td><td class="right">{{ $money($s['unit_price']) }}</td><td class="right">{{ $money($s['quantity'] * $s['unit_price']) }}</td></tr></tbody>
            </table>
        @endif

        <div class="totals"><table class="amounts">
            @if($thermal)<tr><th scope="row">Subtotal</th><td class="right">{{ $money($s['quantity'] * $s['unit_price']) }}</td></tr>@endif
            <tr><th scope="row">Biaya antar</th><td class="right">{{ $money($s['delivery_fee'] ?? 0) }}</td></tr>
            <tr><th scope="row">Diskon</th><td class="right">{{ $money($s['discount'] ?? 0) }}</td></tr>
            <tr><th scope="row">Total tagihan</th><td class="right"><strong>{{ $money($s['total']) }}</strong></td></tr>
            <tr><th scope="row">Total terbayar</th><td class="right">{{ $money($s['paid']) }}</td></tr>
            <tr class="balance"><th scope="row">Sisa saat terbit</th><td class="right">{{ $money($s['balance']) }}</td></tr>
        </table></div>

        @if($payments->isNotEmpty())
            <section>
                <h2>{{ $doc->kind === 'payment_receipt' ? 'Pembayaran diterima' : 'Pembayaran terverifikasi' }}</h2>
                @foreach($payments as $payment)
                    <div class="payment">
                        <p><strong>{{ $money($payment['amount']) }}</strong> · {{ $payment['method'] }}</p>
                        <p class="wrap">Referensi {{ $payment['reference'] }}</p>
                        <p class="muted">{{ $date($payment['verified_at']) }} · {{ $payment['verified_by'] }}</p>
                    </div>
                @endforeach
            </section>
        @endif
    </article>
</body>
</html>
