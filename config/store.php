<?php

return [
    'owner_whatsapp' => env('OWNER_WHATSAPP') ?: '6282245917580',
    'whatsapp_url' => 'https://wa.me/'.(env('OWNER_WHATSAPP') ?: '6282245917580'),
    'instagram_url' => 'https://www.instagram.com/villadapur/',
    'maps_url' => 'https://maps.app.goo.gl/4qCrZwaXSSgQVgy6A',
    'payment_methods' => array_values(array_filter(array_map('trim', explode(',', env('PAYMENT_METHODS', ''))))),
    'catalog_cache_seconds' => env('CATALOG_CACHE_SECONDS', 300),
];
