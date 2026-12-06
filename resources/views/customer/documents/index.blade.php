<x-customer.layout active="documents">
    <x-slot:title>Invoice &amp; Nota</x-slot:title>
    <div class="customer-page-heading"><div><h1>Invoice &amp; Nota</h1><p>Dokumen transaksi berdasarkan snapshot resmi DapurVilla.</p></div></div>
    <section class="customer-panel">
        @if($documents->isEmpty())<div class="empty-state">Dokumen muncul setelah pesanan dikonfirmasi atau pembayaran diverifikasi admin.</div>@else
            @foreach($documents as $document)<article class="document-list-row"><div class="document-icon"><x-customer.icon name="receipt"/></div><div class="document-description"><strong>{{ App\Models\Document::LABELS[$document->kind] }} · Pesanan #{{ $document->order_id }}</strong><small>{{ $document->order->item }} · Diterbitkan {{ $document->issued_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</small>@if($document->kind==='payment_receipt')<small>Kuitansi tersedia setelah pembayaran diverifikasi, terlepas dari progres pesanan.</small>@endif</div><div class="document-actions"><a href="{{ route('documents.show',[$document,'preview']) }}">Pratinjau</a><a href="{{ route('documents.show',[$document,'pdf']) }}">Unduh PDF</a><a href="{{ route('documents.show',[$document,'58']) }}">58 mm</a><a href="{{ route('documents.show',[$document,'80']) }}">80 mm</a></div></article>@endforeach
            <div class="pagination-links">{{ $documents->links() }}</div>
        @endif
    </section>
</x-customer.layout>
