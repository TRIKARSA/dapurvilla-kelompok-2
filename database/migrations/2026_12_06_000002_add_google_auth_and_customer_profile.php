<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('ALTER TABLE users ADD COLUMN IF NOT EXISTS google_id varchar(255)');
        DB::statement('ALTER TABLE users ADD COLUMN IF NOT EXISTS phone varchar(40)');
        DB::statement('ALTER TABLE users ADD COLUMN IF NOT EXISTS primary_address varchar(500)');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS users_google_id_unique ON users (google_id)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_google_id_unique');
        DB::statement('ALTER TABLE users DROP COLUMN IF EXISTS google_id, DROP COLUMN IF EXISTS phone, DROP COLUMN IF EXISTS primary_address');
    }
};
