<?php
// Check HTTP, the production database connection, and the migrated schema.
try {
    $response = file_get_contents('http://127.0.0.1:8080/up');
    if ($response === false) exit(1);
    require __DIR__.'/../../vendor/autoload.php';
    $app = require __DIR__.'/../../bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    Illuminate\Support\Facades\DB::select('SELECT 1 FROM menus LIMIT 1');
} catch (Throwable $e) {
    fwrite(STDERR, "Application readiness failed\n");
    exit(1);
}
