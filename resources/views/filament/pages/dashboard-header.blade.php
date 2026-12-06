<header class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
    <div>
        <h1 class="text-[clamp(1.65rem,3vw,2.15rem)] leading-tight font-bold tracking-tight text-[#251f19]">Dasbor operasional</h1>
        <time class="mt-1 block text-sm text-[#625d54]" datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('l, j F Y') }}</time>
    </div>
    <form action="{{ \App\Filament\Resources\OrderResource::getUrl() }}" role="search" class="flex w-full max-w-sm items-center gap-1 rounded border border-[#d9d2c7] bg-white pr-1 md:max-w-64">
        <label for="admin-order-search" class="sr-only">Cari pesanan</label>
        <input id="admin-order-search" class="min-h-10 min-w-0 flex-1 px-3 text-sm text-[#251f19] placeholder:text-[#716b60]" type="search" name="search" placeholder="Cari pesanan…">
        <button type="submit" aria-label="Cari" class="inline-flex min-h-10 min-w-9 items-center justify-center text-[#42553f] hover:bg-[#edf0e9]"><x-filament::icon icon="heroicon-o-magnifying-glass" class="size-4"/></button>
    </form>
</header>
