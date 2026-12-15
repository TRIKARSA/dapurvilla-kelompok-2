<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Moves the catalogue into the shared `menus` table (Create, Update and Delete all use it). The 35 legacy
 * packages keep their codes, prices and images. Orders never reference this table: they store a text
 * snapshot, so later catalogue changes cannot rewrite old orders. Contract: docs/KATALOG-MENU.md.
 */
return new class extends Migration {
    /**
     * Frozen copy of config/pricelist.php at the time of this migration: [code, name, category, price, items].
     * Never edit it: up() and the rollback guard in down() depend on it, not on the config file.
     */
    public const SEED = [
        ['01-1', 'Nasi Putih · Ayam Bakar Paha Utuh', 'Nasi Kotak', 22000, ['Nasi Putih', 'Ayam Bakar Paha Utuh', 'Sambal Goreng Ati, Kentang', 'Tahu Tempe Kuning', 'Urap-Urap']],
        ['01-2', 'Nasi Uduk · Ayam Bakar', 'Nasi Kotak', 17000, ['Nasi Uduk', 'Ayam Bakar', '1/2 Potong Telur Bali', 'Tahu Tempe Kuning', 'Urap-Urap']],
        ['01-3', 'Nasi Uduk · Ayam Goreng Kremes', 'Nasi Kotak', 20000, ['Nasi Uduk', 'Ayam Goreng Kremes', 'Sambal Goreng Ati, Kentang', 'Perkedel', 'Mie Bihun Goreng', 'Sambal']],
        ['02-1', 'Nasi Putih · Ayam Bakar', 'Nasi Kotak', 14000, ['Nasi Putih', 'Ayam Bakar', 'Tahu Tempe Kuning', 'Urap-Urap']],
        ['02-2', 'Nasi Putih · Ayam Bakar Paha Utuh', 'Nasi Kotak', 19000, ['Nasi Putih', 'Ayam Bakar Paha Utuh', 'Tahu Tempe Kuning', 'Urap-Urap', 'Lalapan']],
        ['02-3', 'Nasi Putih · Ayam Sambal Daun Jeruk', 'Nasi Kotak', 13500, ['Nasi Putih', 'Ayam Sambal Daun Jeruk', 'Oseng Wortel + Kacang Panjang', 'Mie Goreng']],
        ['03-1', 'Nasi Putih · Ayam Rica-rica', 'Nasi Kotak', 14000, ['Nasi Putih', 'Ayam Rica-rica', 'Oseng Jagung + Wortel', 'Tahu Goreng Krispy', 'Mie Goreng']],
        ['03-2', 'Nasi Kuning · Ayam Bakar', 'Nasi Kotak', 19000, ['Nasi Kuning', 'Ayam Bakar', 'Sambal Goreng Ati, Kentang', 'Mie Bihun Goreng', 'Orek Tempe', 'Irisan Telur Goreng']],
        ['03-3', 'Nasi Putih · Ayam Bakar', 'Nasi Kotak', 15000, ['Nasi Putih', 'Ayam Bakar', 'Orek Tempe', 'Tahu Goreng Krispy', 'Sambal Terong']],
        ['04-1', 'Nasi Kuning · Ayam Goreng Kremes', 'Nasi Kotak', 15000, ['Nasi Kuning', 'Ayam Goreng Kremes', 'Sambal Goreng Ati, Kentang', 'Mie Goreng']],
        ['04-2', 'Nasi Putih · Ayam Bakar', 'Nasi Kotak', 16000, ['Nasi Putih', 'Ayam Bakar', 'Tahu Tempe Kuning', 'Rempah (adonan Udang, Telur Kelapa Muda)', 'Urap-Urap']],
        ['04-3', 'Nasi Putih · Empal Daging', 'Nasi Kotak', 24000, ['Nasi Putih', 'Empal Daging', 'Dadar Jagung', 'Sayur Asem', 'Botok Lamtoro Tempe', 'Sambal']],
        ['05-1', 'Nasi Putih · Ayam Bakar Paha Utuh', 'Nasi Box Thinwall', 25000, ['Nasi Putih', 'Ayam Bakar Paha Utuh', 'Sambal Goreng Ati, Kentang', 'Mie Goreng', 'Urap-Urap']],
        ['05-2', 'Nasi Uduk · Ayam Goreng Serundeng', 'Nasi Kotak', 19000, ['Nasi Uduk', 'Ayam Goreng Serundeng', 'Sambal Goreng Ati, Kentang', 'Mie Bihun Goreng', 'Orek Tempe', 'Irisan Telur Goreng']],
        ['05-3', 'Nasi Putih · Ayam Goreng Kremes', 'Nasi Kotak', 15000, ['Nasi Putih', 'Ayam Goreng Kremes', 'Mie Goreng', 'Sambal Goreng Ati, Kentang', 'Oseng Buncis + Wortel']],
        ['06-1', 'Nasi Putih · Ayam Bakar', 'Nasi Kotak', 17500, ['Nasi Putih', 'Ayam Bakar', 'Tahu Tempe Kuning', '1/2 Potong Telur Bali', 'Urap-Urap', 'Peyek Kacang']],
        ['06-2', 'Nasi Kuning · Ayam Goreng Kremes', 'Nasi Kotak', 15000, ['Nasi Kuning', 'Ayam Goreng Kremes', 'Sambal Goreng Ati, Kentang', 'Mie Goreng']],
        ['06-3', 'Nasi Liwet · Ayam Goreng Serundeng', 'Nasi Box Thinwall', 24000, ['Nasi Liwet', 'Ayam Goreng Serundeng', 'Sambel Goreng Ati, Kentang', 'Oseng Daun Pepaya', 'Tongkol Suwir Pedas']],
        ['07-1', 'Nasi Putih · Ayam Goreng Kremes', 'Nasi Kotak', 18000, ['Nasi Putih', 'Ayam Goreng Kremes', 'Sambal Goreng Ati, Kentang', 'Mie Goreng', 'Telur Rebus', 'Sambal']],
        ['07-2', 'Nasi Putih · Ayam Bakar Paha Utuh', 'Nasi Kotak', 18000, ['Nasi Putih', 'Ayam Bakar Paha Utuh', 'Tahu Goreng Krispy', 'Sambal']],
        ['07-3', 'Nasi Putih · Ayam Bakar', 'Nasi Kotak', 17000, ['Nasi Putih', 'Ayam Bakar', 'Oseng Buncis + Wortel', 'Sambal Goreng Ati, Kentang, Telur Puyuh', 'Mie Goreng']],
        ['08-1', 'Nasi Putih · Ayam Bakar', 'Nasi Kotak', 19000, ['Nasi Putih', 'Ayam Bakar', 'Urap-Urap', 'Telur Bali Utuh', 'Tahu Tempe Kuning']],
        ['08-2', 'Nasi Putih · Ayam Bumbu', 'Nasi Box Thinwall', 12000, ['Nasi Putih', 'Ayam Bumbu', 'Tahu Goreng Krispy', 'Mie Goreng']],
        ['08-3', 'Nasi Kuning · Ayam Goreng Kremes', 'Nasi Bento', 16000, ['Nasi Kuning', 'Ayam Goreng Kremes', 'Mie Goreng', 'Perkedel', 'Orek Tempe']],
        ['09-1', 'Nasi Kuning · Ayam Goreng Kremes Paha Utuh', 'Nasi Kotak', 28000, ['Nasi Kuning', 'Ayam Goreng Kremes Paha Utuh', 'Telur Goreng Suwir', 'Kering Tempe', 'Sambel Goreng Ati Kentang', 'Perkedel', 'Mie Goreng', 'Kerupuk Udang']],
        ['09-2', 'Nasi Putih · Ayam Bakar Paha Utuh', 'Nasi Kotak', 23500, ['Nasi Putih', 'Ayam Bakar Paha Utuh', 'Telur Ceplok cetak', 'Mie Goreng', 'Sambel Goreng Ati Kentang']],
        ['09-3', 'Kue Putu Ayu · Pastel Basah', 'Snack Box', 13000, ['Kue Putu Ayu', 'Pastel Basah', 'Lemper', 'Apem']],
        ['10-1', 'Nasi Kuning · Ayam Goreng Kremes', 'Nasi Kotak', 20000, ['Nasi Kuning', 'Ayam Goreng Kremes', 'Sambel Goreng Ati Kentang', 'Mie Goreng', 'Perkedel']],
        ['10-2', 'Nasi Putih · Ayam Bakar', 'Tumpeng', null, ['Nasi Putih', 'Ayam Bakar', 'Sambel Goreng Ati Kentang', 'Telur Rebus', 'Tahu Tempe Kuning', 'Urap-urap', 'Rempah', 'Peyek Udang']],
        ['10-3', 'Nasi Liwet · Paru Goreng Kremes', 'Nasi Kotak', 22000, ['Nasi Liwet', 'Paru Goreng Kremes', 'Sambel Teri', 'Tumis Daun Pepaya', 'Dadar Jagung', 'Kerupuk']],
        ['11-1', 'Nasi Putih · Ayam Bumbu', 'Nasi Kotak', 13500, ['Nasi Putih', 'Ayam Bumbu', 'Mie Goreng', 'Oseng Buncis+Wortel']],
        ['11-2', 'Nasi Putih · Krengsengan Daging', 'Nasi Kotak', 23000, ['Nasi Putih', 'Krengsengan Daging', 'Oseng Buncis+Wortel/Mie Goreng', 'Sambel Goreng Kentang Ati', 'Telur Bumbu Utuh']],
        ['11-3', 'Nasi Uduk · Ayam Bakar', 'Nasi Kotak', 19000, ['Nasi Uduk', 'Ayam Bakar', 'Oseng Daun Pepaya', 'Perkedel', 'Telur bumbu ½']],
        ['12-1', 'Nasi Putih · Ayam Bakar', 'Nasi Kotak', 21000, ['Nasi Putih', 'Ayam Bakar', 'Telur bumbu utuh', 'Oseng Buncis+Wortel', 'Sambel Goreng Ati Kentang', 'Kerupuk']],
        ['12-2', 'Gado-Gado', 'Gado-Gado', 13000, []],
    ];

    /** The only seeded package without a price ("Harga dikonfirmasi admin"). */
    private const PRICE_ON_REQUEST = '10-2';

    public function up(): void
    {
        $categories = "'Nasi Kotak', 'Nasi Box Thinwall', 'Nasi Bento', 'Tumpeng', 'Snack Box', 'Gado-Gado'";

        DB::unprepared(<<<SQL
            CREATE TABLE menu_codes (
                code varchar(40) PRIMARY KEY,
                issued_at timestamptz NOT NULL DEFAULT now()
            );
            COMMENT ON TABLE menu_codes IS 'Every menu code ever issued. Never delete rows: a deleted menu keeps its code reserved.';

            CREATE TABLE menus (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                code varchar(40) NOT NULL CONSTRAINT menus_code_key UNIQUE
                    CONSTRAINT menus_code_format CHECK (code ~ '^[a-z0-9]+(-[a-z0-9]+)*$'),
                name varchar(120) NOT NULL CONSTRAINT menus_name_not_blank CHECK (btrim(name) <> ''),
                category varchar(40) NOT NULL CONSTRAINT menus_category_check CHECK (category IN ($categories)),
                items jsonb NOT NULL DEFAULT '[]' CONSTRAINT menus_items_array CHECK (jsonb_typeof(items) = 'array'),
                price bigint,
                image_path varchar(255) NOT NULL CONSTRAINT menus_image_path_format
                    CHECK (image_path ~ '^(pricelist|menu)/[A-Za-z0-9_-][A-Za-z0-9._-]*$' AND image_path !~ '\.\.'),
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now()
            );

            CREATE FUNCTION menus_reject_identity_change() RETURNS trigger LANGUAGE plpgsql AS \$\$
            BEGIN
                IF NEW.id IS DISTINCT FROM OLD.id OR NEW.code IS DISTINCT FROM OLD.code THEN
                    RAISE EXCEPTION 'Kode dan ID menu tidak dapat diubah.' USING ERRCODE = 'P0001';
                END IF;
                RETURN NEW;
            END \$\$;

            CREATE TRIGGER menus_identity_immutable BEFORE UPDATE OF id, code ON menus
                FOR EACH ROW EXECUTE FUNCTION menus_reject_identity_change();

            -- A code that was ever issued fails here (menu_codes_pkey), even after its menu is deleted.
            CREATE FUNCTION menus_reserve_code() RETURNS trigger LANGUAGE plpgsql AS \$\$
            BEGIN
                INSERT INTO menu_codes (code) VALUES (NEW.code);
                RETURN NEW;
            END \$\$;

            CREATE TRIGGER menus_reserve_code BEFORE INSERT ON menus
                FOR EACH ROW EXECUTE FUNCTION menus_reserve_code();
            SQL);

        foreach (self::SEED as [$code, $name, $category, $price, $items]) {
            DB::table('menus')->insert([
                'code' => $code, 'name' => $name, 'category' => $category, 'price' => $price,
                'items' => json_encode($items, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'image_path' => "pricelist/$code.webp",
            ]);
        }

        // Only the seeded price-on-request package (its code and its own id) may keep a NULL price.
        // Both branches are fully determined, so NULL never slips through as UNKNOWN.
        $id = (int) DB::table('menus')->where('code', self::PRICE_ON_REQUEST)->value('id');
        DB::statement("ALTER TABLE menus ADD CONSTRAINT menus_price_rule CHECK (
            (price IS NOT NULL AND price BETWEEN 1 AND 10000000)
            OR (price IS NULL AND code = '".self::PRICE_ON_REQUEST."' AND id = $id))");
    }

    public function down(): void
    {
        // Dropping the tables loses every change admins made, so refuse unless the catalogue is exactly the seed.
        if ($difference = $this->differenceFromSeed()) {
            throw new RuntimeException("Rollback menus dibatalkan: $difference. Backup tabel menus, menu_codes, dan folder public/images/menu, lalu hapus tabel secara manual jika memang disengaja.");
        }

        DB::unprepared('DROP TABLE menus; DROP TABLE IF EXISTS menu_codes;
            DROP FUNCTION menus_reject_identity_change(); DROP FUNCTION IF EXISTS menus_reserve_code();');
    }

    private function differenceFromSeed(): ?string
    {
        $seed = collect(self::SEED)->keyBy(0);
        $rows = DB::table('menus')->get()->keyBy('code');
        if ($added = $rows->keys()->diff($seed->keys())->values()->all()) return 'ada menu baru ('.implode(', ', $added).')';
        if ($deleted = $seed->keys()->diff($rows->keys())->values()->all()) return 'menu awal sudah dihapus ('.implode(', ', $deleted).')';
        foreach (self::SEED as [$code, $name, $category, $price, $items]) {
            $row = $rows[$code];
            $current = [$row->name, $row->category, $row->price === null ? null : (int) $row->price, json_decode($row->items, true), $row->image_path];
            if ($current !== [$name, $category, $price, $items, "pricelist/$code.webp"]) return "menu $code sudah diubah";
        }
        // Databases migrated before menu_codes existed have no such table.
        if (DB::scalar("SELECT to_regclass('menu_codes') IS NOT NULL")
            && ($issued = DB::table('menu_codes')->pluck('code')->diff($seed->keys())->values()->all())) {
            return 'pernah ada menu baru yang kemudian dihapus ('.implode(', ', $issued).')';
        }

        return null;
    }
};
