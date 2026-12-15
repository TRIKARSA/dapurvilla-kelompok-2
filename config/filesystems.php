<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),
    'disks' => [
        'local' => [
            'driver' => 'local', 'root' => storage_path('app/private'), 'serve' => true,
            'throw' => false, 'report' => false,
        ],
        'public' => [
            'driver' => 'local', 'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage', 'visibility' => 'public', 'throw' => false, 'report' => false,
        ],
        // Catalogue photos: pricelist/ is committed, menu/ holds admin uploads (git-ignored, back it up with the menus table).
        'catalog' => [
            'driver' => 'local', 'root' => public_path('images'),
            'url' => env('APP_URL').'/images', 'visibility' => 'public', 'throw' => false, 'report' => false,
        ],
    ],
];
