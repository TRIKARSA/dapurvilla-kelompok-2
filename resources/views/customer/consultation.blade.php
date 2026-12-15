<x-customer.layout active="consultation">
    <x-slot:title>Konsultasi menu</x-slot:title>
    @php
        $money = fn ($amount) => 'Rp '.number_format($amount, 0, ',', '.');
        $number = fn ($quantity) => number_format($quantity, 0, ',', '.');
    @endphp

    <header class="grid overflow-hidden rounded-xl border border-brand-border bg-[#f1e7d6] sm:grid-cols-[minmax(0,1fr)_minmax(0,.65fr)]">
        <div class="self-center p-5 sm:p-7">
            <h1 class="m-0 text-3xl leading-tight font-bold sm:text-4xl">Rencanakan menu acara</h1>
            <p class="mt-2 max-w-md text-[#655343]">Bandingkan pilihan dari katalog Dapur Villa berdasarkan jenis acara, jumlah tamu, dan anggaran Anda.</p>
        </div>
        <img class="h-36 w-full object-cover sm:h-full sm:max-h-56" src="{{ asset('images/dapur-villa/hero.webp') }}" alt="" width="838" height="466">
    </header>

    @if($results !== null)
        <section class="mt-6" aria-labelledby="consultation-results">
            <div class="flex flex-wrap items-center justify-between gap-x-4">
                <h2 id="consultation-results" class="m-0 text-2xl font-semibold">Rekomendasi menu</h2>
                <a class="inline-flex min-h-11 items-center font-semibold text-[#40583a] underline underline-offset-4" href="#consultation-brief">Ubah kebutuhan</a>
            </div>
            <dl class="mt-3 grid gap-x-5 gap-y-3 rounded-xl border border-brand-border bg-brand-paper p-4 sm:grid-cols-2 xl:grid-cols-4">
                <div><dt class="text-xs text-[#6d6055]">Acara</dt><dd class="font-semibold text-brand-dark">{{ $inputs['event'] }} · {{ $number($inputs['guests']) }} tamu</dd></div>
                <div><dt class="text-xs text-[#6d6055]">Anggaran menu</dt><dd class="font-semibold tabular-nums text-brand-dark">{{ $money($inputs['budget']) }}</dd></div>
                <div><dt class="text-xs text-[#6d6055]">Batas per tamu</dt><dd class="font-semibold tabular-nums text-brand-dark">{{ $money(intdiv($inputs['budget'], $inputs['guests'])) }}</dd></div>
                <div><dt class="text-xs text-[#6d6055]">Prioritas</dt><dd class="font-semibold text-brand-dark">{{ $priorities[$inputs['priority']] }}</dd></div>
            </dl>

            @if($results)
                <div class="my-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                    <p class="max-w-2xl text-sm text-[#6d6055]">Tiap paket adalah pilihan untuk seluruh tamu, dengan asumsi satu porsi per orang. Harga akhir dan biaya antar dikonfirmasi admin.</p>
                    <p class="text-sm font-semibold text-[#40583a]">{{ $fromGroq ? 'Urutan dibantu AI' : 'Pilihan berdasarkan katalog' }}</p>
                </div>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($results as $code => $package)
                        <article class="flex min-w-0 flex-col overflow-hidden rounded-xl border {{ $loop->first ? 'border-[#91a484]' : 'border-brand-border' }} bg-brand-paper">
                            <img src="{{ $package['image_url'] }}" class="aspect-[2/1] w-full bg-[#efe7d8] object-cover" alt="">
                            <div class="flex flex-1 flex-col p-4">
                                <div class="mb-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <span class="text-xs font-semibold text-[#52654a]">{{ $package['category'] }}</span>
                                    @if($loop->first)<span class="pill">Pilihan utama</span>@endif
                                </div>
                                <h3 class="m-0 text-lg leading-snug font-semibold">{{ $package['name'] }}</h3>
                                @if($package['items'])
                                    <details class="mt-1 text-sm leading-relaxed text-stone-700">
                                        <summary class="min-h-11 cursor-pointer py-2.5 font-semibold underline underline-offset-4">Lihat {{ count($package['items']) }} isi paket</summary>
                                        <ul class="list-disc space-y-1 ps-5">
                                            @foreach($package['items'] as $item)<li>{{ $item }}</li>@endforeach
                                        </ul>
                                    </details>
                                @endif
                                <dl class="mt-auto space-y-1 border-t border-brand-border pt-3 text-sm tabular-nums">
                                    <div class="flex flex-wrap justify-between gap-x-3"><dt>Harga per porsi</dt><dd>{{ $money($package['price']) }}</dd></div>
                                    <div class="flex flex-wrap justify-between gap-x-3 font-bold text-brand-dark"><dt>Estimasi {{ $number($inputs['guests']) }} porsi</dt><dd>{{ $money($package['estimate']) }}</dd></div>
                                    <div class="flex flex-wrap justify-between gap-x-3 text-[#40583a]"><dt>Sisa anggaran menu</dt><dd>{{ $money($inputs['budget'] - $package['estimate']) }}</dd></div>
                                </dl>
                                <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-2">
                                    <form method="post" action="{{ route('customer.cart.add') }}">
                                        @csrf
                                        <input type="hidden" name="package" value="{{ $code }}">
                                        <input type="hidden" name="quantity" value="{{ $inputs['guests'] }}">
                                        <input type="hidden" name="continue_to_cart" value="1">
                                        <button class="green-button" type="submit" aria-label="Tambah {{ $number($inputs['guests']) }} porsi {{ $package['name'] }} ke keranjang">Tambah {{ $number($inputs['guests']) }} porsi</button>
                                    </form>
                                    <a class="inline-flex min-h-11 items-center font-semibold text-[#40583a] underline underline-offset-4" href="{{ route('customer.catalog', ['category' => $package['category']]) }}#paket-{{ $code }}">Buka di katalog</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @elseif(!$quoteOptions || $inputs['type'] !== 'Tumpeng')
                <div class="empty-state mt-4 rounded-xl">
                    <p class="font-semibold text-brand-dark">Belum ada paket dengan estimasi sesuai anggaran.</p>
                    @if($minimum !== null)
                        <p class="mt-1">Pilihan termurah di kategori ini mulai dari {{ $money($minimum) }} untuk {{ $number($inputs['guests']) }} tamu. Coba sesuaikan anggaran atau jenis hidangan.</p>
                    @else
                        <p class="mt-1">Coba pilih jenis hidangan lain.</p>
                    @endif
                </div>
            @endif

            @if($quoteOptions)
                <div class="mt-4 rounded-xl border border-brand-border bg-brand-paper p-4 sm:p-5">
                    <h3 class="m-0 text-lg font-semibold">{{ $inputs['type'] === 'Tumpeng' ? 'Tumpeng untuk acara Anda' : 'Pilihan dengan harga konfirmasi' }}</h3>
                    <p class="mt-1 text-[#6d6055]">{{ $inputs['type'] === 'Tumpeng' ? 'Admin perlu mengonfirmasi ukuran, jumlah sajian, dan harga tumpeng sebelum tersedia estimasi.' : 'Harga paket berikut dikonfirmasi admin sebelum bisa dibandingkan dengan anggaran Anda.' }}</p>
                    <ul class="mt-3 divide-y divide-brand-border">
                        @foreach($quoteOptions as $code => $package)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span class="font-semibold text-brand-dark">{{ $package['name'] }}</span>
                                <a class="secondary-button" href="{{ route('customer.catalog', ['category' => $package['category']]) }}#paket-{{ $code }}">Buka di katalog</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif

    <section class="mt-6 scroll-mt-24" aria-labelledby="consultation-brief">
        <h2 id="consultation-brief" class="m-0 text-2xl font-semibold">{{ $results === null ? 'Kebutuhan acara' : 'Ubah kebutuhan acara' }}</h2>
        <form class="mt-3 grid gap-4 rounded-xl border border-brand-border bg-brand-paper p-4 sm:grid-cols-2 sm:p-5"
            method="post" action="{{ route('customer.consultation.suggest') }}"
            x-data="{ submitting: false }" @submit="submitting = true" @pageshow.window="submitting = false">
            @csrf
            <label class="form-field m-0">
                <span>Jenis acara</span>
                <select name="event" required>
                    @foreach($events as $event)
                        <option value="{{ $event }}" @selected(old('event', $inputs['event'] ?? '') === $event)>{{ $event }}</option>
                    @endforeach
                </select>
            </label>
            <label class="form-field m-0">
                <span>Jenis hidangan</span>
                <select name="type" required>
                    @foreach($types as $type)
                        <option value="{{ $type }}" @selected(old('type', $inputs['type'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </label>
            <label class="form-field m-0">
                <span>Jumlah tamu</span>
                <input name="guests" type="number" inputmode="numeric" min="1" max="10000" placeholder="Contoh: 50" value="{{ old('guests', $inputs['guests'] ?? '') }}" required>
            </label>
            <label class="form-field m-0">
                <span>Total anggaran menu (Rp)</span>
                <input name="budget" type="number" inputmode="numeric" min="1" max="2000000000" placeholder="Contoh: 1000000" value="{{ old('budget', $inputs['budget'] ?? '') }}" required>
                <small class="mt-1 block text-[#6d6055]">Isi anggaran untuk semua tamu sebelum biaya antar.</small>
            </label>
            <fieldset class="min-w-0 sm:col-span-2">
                <legend class="mb-2 font-semibold">Prioritas</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach($priorities as $key => $label)
                        <label class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-brand-border bg-white px-3 py-2 has-checked:border-[#91a484] has-checked:bg-[#edf1e6]">
                            <input class="accent-[#40583a]" type="radio" name="priority" value="{{ $key }}" @checked(old('priority', $inputs['priority'] ?? 'acara') === $key)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <button class="green-button justify-self-start disabled:cursor-wait" type="submit" :disabled="submitting">
                <span x-show="!submitting">Lihat rekomendasi</span>
                <span x-show="submitting" x-cloak>Menyiapkan rekomendasi…</span>
            </button>
        </form>
    </section>
</x-customer.layout>
