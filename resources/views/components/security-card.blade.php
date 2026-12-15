@props(['title', 'description', 'icon' => 'heroicon-o-shield-check'])

<main class="security-page">
    <section class="security-card" aria-labelledby="security-title">
        <a class="security-brand" href="{{ route('home') }}">
            <img src="{{ asset('images/dapur-villa/logo.png') }}" width="44" height="44" alt="">
            <span>Dapur Villa</span>
        </a>
        <div class="security-icon"><x-dynamic-component :component="$icon" aria-hidden="true" /></div>
        <h1 id="security-title">{{ $title }}</h1>
        <p class="security-description">{{ $description }}</p>
        {{ $slot }}
    </section>
</main>
