<?php

// Readiness combines the FPM listener and the real migrated database.
try {
    $socket = @fsockopen('127.0.0.1', 9000, $code, $message, 2);
    if ($socket === false) exit(1);
    fclose($socket);
    require __DIR__.'/../../vendor/autoload.php';
    $app = require __DIR__.'/../../bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    Illuminate\Support\Facades\DB::select('SELECT 1 FROM menus LIMIT 1');
} catch (Throwable $e) {
    fwrite(STDERR, "Application readiness failed\n");
    exit(1);
}
