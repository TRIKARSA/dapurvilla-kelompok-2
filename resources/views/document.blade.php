<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ App\Models\Document::LABELS[$doc->kind] }} #{{ $doc->id }}</title><style>
@page { margin: {{ in_array($format,['pdf','preview']) ? '16mm' : '0' }} }
*{box-sizing:border-box}body{margin:0;font:{{ in_array($format,['pdf','preview']) ? '12pt' : '9pt' }} "DejaVu Sans",sans-serif;color:black}
article{width:{{ in_array($format,['pdf','preview']) ? '100%' : $format.'mm' }};padding:{{ in_array($format,['pdf','preview']) ? '0' : '3mm' }};overflow-wrap:anywhere;word-wrap:break-word}
header.document-brand{display:flex;align-items:center;gap:10px;border-bottom:1px solid #777;padding-bottom:10px}header.document-brand img{width:56px;height:56px;object-fit:contain}header.document-brand p{margin:2px 0;font-size:.8em}
@if($format==='preview')body{max-width:900px;margin:24px auto;padding:24px;background:#fff;font:14px/1.55 Arial,sans-serif}button{margin-bottom:16px;padding:10px 14px;background:#512409;color:#fff;border:0;border-radius:4px;cursor:pointer}article{border:1px solid #e5dcc9;padding:28px}@media print{body{margin:0;padding:0}button{display:none}article{border:0}}@endif
h1{font-size:1.3em}h2{font-size:1.05em}p{margin:.4em 0}hr{border:0;border-top:1px dashed #555}section{page-break-inside:avoid}
@media print{button{display:none}}
</style></head><body>@if($format!=='pdf')<button onclick="window.print()">{{ $format==='preview' ? 'Cetak / Simpan PDF' : 'Cetak '.$format.' mm' }}</button>@endif
@php($money = fn ($value) => 'Rp '.number_format($value,0,',','.'))
<article><header class="document-brand"><img src="{{ $format==='pdf' ? public_path('images/logo.png') : asset('images/logo.png') }}" alt=""><div><strong>{{ $s['seller'] }}</strong><p>{{ config('store.owner_whatsapp') }}</p><p>villadapur · Gresik, Jawa Timur</p></div></header><h1>{{ App\Models\Document::LABELS[$doc->kind] }} #{{ $doc->id }}</h1>
<p>Pesanan #{{ $doc->order_id }}</p><p>{{ $doc->issued_at->timezone(config('app.timezone'))->format('d/m/Y H:i:s T') }}</p><hr>
<p>{{ $s['customer']['name'] }}<br>{{ $s['customer']['email'] }}</p>
@if($s['fulfillment']==='delivery')<p>{{ $s['address'] }}</p>@endif
<hr><p>{{ $s['item'] }}<br>{{ $s['quantity'] }} × {{ $money($s['unit_price']) }}</p><p>Total tagihan <strong>{{ $money($s['total']) }}</strong></p>
@foreach($s['payments'] as $p)
@if($doc->kind!=='payment_receipt' || $p['id']==$doc->payment_id)
<section><hr><h2>Pembayaran #{{ $p['id'] }}</h2><p>{{ $money($p['amount']) }} · {{ $p['method'] }}</p><p>Referensi {{ $p['reference'] }}</p><p>Diverifikasi {{ \Illuminate\Support\Carbon::parse($p['verified_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i:s T') }}<br>{{ $p['verified_by'] }}</p></section>
@endif
@endforeach
<hr><p>Total terbayar {{ $money($s['paid']) }}</p><p>Sisa saat diterbitkan <strong>{{ $money($s['balance']) }}</strong></p></article></body></html>
