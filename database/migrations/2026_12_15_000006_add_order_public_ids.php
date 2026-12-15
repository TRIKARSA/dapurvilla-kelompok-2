<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(file_get_contents(database_path('sql/order-public-ids.sql')));
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE orders DROP COLUMN public_id');
    }
};
