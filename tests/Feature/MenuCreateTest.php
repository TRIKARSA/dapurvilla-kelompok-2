<?php

use App\Filament\Resources\{CreateMenu, MenuResource};
use App\Models\{Menu, Order, User};
use App\Services\{AccountSignIn, MenuCatalog};
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\{DB, Gate, Http, Storage};
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

final class MenuCreateTest extends TestCase
{
    private User $admin;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $schema = 'menu_test_'.bin2hex(random_bytes(8));
        DB::statement("CREATE SCHEMA $schema");
        DB::statement("SET LOCAL search_path TO $schema");
        DB::unprepared(file_get_contents(database_path('store.sql')));
        (require database_path('migrations/2026_12_15_000004_add_two_factor_authentication.php'))->up();
        (require database_path('migrations/2026_12_15_000005_add_midtrans_payments.php'))->up();
        (require database_path('migrations/2026_12_15_000006_add_order_public_ids.php'))->up();
        (require database_path('migrations/2026_12_16_000007_create_menus.php'))->up();
        Storage::fake('catalog');
        $this->customer = User::create(['name' => 'Ayu', 'email' => 'ayu@example.test', 'password' => 'a-test-passphrase',
            'phone' => '08123456789', 'primary_address' => 'Jl. Melati 1']);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'admin-test-passphrase']);
        $this->admin->forceFill(['is_admin' => true, 'two_factor_secret' => app(\PragmaRX\Google2FA\Google2FA::class)->generateSecretKey()])->save();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('menu.webp', file_get_contents(public_path('images/pricelist/01-1.webp')));
    }

    private function asVerifiedAdmin(): static
    {
        return $this->actingAs($this->admin, 'admin')
            ->withSession(['two_factor_verified' => app(AccountSignIn::class)->sessionProof($this->admin)]);
    }

    /** Runs raw SQL in a savepoint and asserts PostgreSQL itself rejected it. */
    private function assertSqlRejected(string $sql, string $sqlState, string $needle, ?string $setup = null): void
    {
        DB::beginTransaction();
        try {
            if ($setup) DB::unprepared($setup);
            DB::statement($sql);
            $this->fail("Database menerima: $sql");
        } catch (QueryException $e) {
            $this->assertSame($sqlState, $e->errorInfo[0], $e->getMessage());
            $this->assertStringContainsString($needle, $e->getMessage());
        } finally {
            DB::rollBack();
        }
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_16_000007_create_menus.php');
    }

    private function seedRow(string $code): array
    {
        return collect($this->migration()::SEED)->firstWhere(0, $code);
    }

    private function validForm(): array
    {
        return ['name' => 'Nasi Kotak Rendang', 'category' => 'Nasi Kotak', 'items' => ['Nasi Putih', 'Rendang'], 'price' => 32000, 'image_path' => $this->photo()];
    }

    private function legacyPrice(string $code): ?int
    {
        return DB::table('menus')->where('code', $code)->value('price');
    }

    public function test_migration_copies_all_35_legacy_packages_unchanged(): void
    {
        $seed = $this->migration()::SEED;
        $this->assertCount(35, $seed);
        $this->assertSame(array_column($seed, 0), Menu::orderBy('id')->pluck('code')->all());
        $this->assertSame(array_column($seed, 0), DB::table('menu_codes')->orderBy('code')->pluck('code')->all());
        foreach ($seed as [$code, $name, $category, $price, $items]) {
            $menu = Menu::where('code', $code)->sole();
            $this->assertSame([$name, $category, $items, $price, "pricelist/$code.webp"],
                [$menu->name, $menu->category, $menu->items, $menu->price, $menu->image_path], $code);
            $this->assertFileExists(public_path("images/$menu->image_path"));
        }
        $this->assertNull($this->legacyPrice('10-2'));
        $this->assertSame('Nasi Putih · Ayam Bakar', Menu::where('code', '10-2')->value('name'));
    }

    public function test_price_rule_is_enforced_by_postgresql(): void
    {
        $columns = "INSERT INTO menus (code, name, category, items, price, image_path) VALUES";
        // NULL on a new menu, on a legacy menu other than 10-2, on a fresh row reusing code 10-2, and out-of-range prices.
        $this->assertSqlRejected("$columns ('menu-baru', 'Menu baru', 'Nasi Kotak', '[]', NULL, 'menu/a.webp')", '23514', 'menus_price_rule');
        $this->assertSqlRejected("UPDATE menus SET price = NULL WHERE code = '01-1'", '23514', 'menus_price_rule');
        $this->assertSqlRejected("$columns ('menu-nol', 'Menu nol', 'Nasi Kotak', '[]', 0, 'menu/a.webp')", '23514', 'menus_price_rule');
        $this->assertSqlRejected("$columns ('menu-mahal', 'Menu mahal', 'Nasi Kotak', '[]', 10000001, 'menu/a.webp')", '23514', 'menus_price_rule');
        $this->assertSqlRejected("$columns ('10-2', 'Tumpeng baru', 'Tumpeng', '[]', NULL, 'menu/a.webp')",
            '23514', 'menus_price_rule', setup: "DELETE FROM menus WHERE code = '10-2'; DELETE FROM menu_codes WHERE code = '10-2';");
        $this->assertSame(22000, $this->legacyPrice('01-1'));

        // Accepted: valid prices at both bounds, and NULL again on the original 10-2.
        DB::statement("$columns ('menu-murah', 'Menu murah', 'Nasi Kotak', '[]', 1, 'menu/a.webp'), ('menu-batas', 'Menu batas', 'Nasi Kotak', '[]', 10000000, 'menu/b.webp')");
        DB::statement("UPDATE menus SET price = 450000 WHERE code = '10-2'");
        DB::statement("UPDATE menus SET price = NULL WHERE code = '10-2'");
        $this->assertNull($this->legacyPrice('10-2'));
        $this->assertSame(10000000, $this->legacyPrice('menu-batas'));
    }

    public function test_code_and_id_can_never_change(): void
    {
        $menu = Menu::where('code', '01-1')->sole();
        $menu->update(['name' => 'Nasi Kuning Spesial']);
        $this->assertSame('01-1', $menu->fresh()->code);

        $menu->code = 'kode-baru';
        $this->assertThrows(fn () => $menu->save(), LogicException::class);
        $this->assertSqlRejected("UPDATE menus SET code = 'kode-baru' WHERE code = '01-1'", 'P0001', 'tidak dapat diubah');
        $this->assertSqlRejected("UPDATE menus SET id = id + 1000 WHERE code = '01-1'", '428C9', 'id');
        $this->assertSame('01-1', Menu::find($menu->id)->code);
    }

    public function test_codes_are_unique_slugs_of_at_most_40_characters(): void
    {
        $catalog = app(MenuCatalog::class);
        $data = ['name' => 'Nasi Kotak Ayam Bakar', 'category' => 'Nasi Kotak', 'items' => ['Ayam Bakar'], 'price' => 25000, 'image_path' => 'menu/a.webp'];
        $this->assertSame('nasi-kotak-ayam-bakar', $catalog->create($data)->code);
        $this->assertSame('nasi-kotak-ayam-bakar-2', $catalog->create($data)->code);
        $this->assertSame('menu', $catalog->create(['name' => '!!!'] + $data)->code);

        $long = str_repeat('Rendang Daging Sapi ', 6);
        $slug = \Illuminate\Support\Str::slug($long);
        foreach (range(1, 99) as $n) {
            DB::table('menus')->insert(['code' => MenuCatalog::candidate($slug, $n), 'name' => 'x', 'category' => 'Nasi Kotak', 'price' => 1, 'image_path' => 'menu/a.webp']);
        }
        $code = $catalog->create(['name' => $long] + $data)->code;
        $this->assertStringEndsWith('-100', $code);
        $this->assertSame(40, strlen($code));
        foreach ([1, 2, 100, 99999] as $n) {
            $candidate = MenuCatalog::candidate($slug, $n);
            $this->assertLessThanOrEqual(40, strlen($candidate));
            $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $candidate);
        }
    }

    public function test_code_collision_is_retried_after_rolling_back_to_a_savepoint(): void
    {
        // Forces one real unique violation: on the first insert only, a trigger inserts the same code first.
        DB::unprepared(<<<'SQL'
            CREATE SEQUENCE menu_collision_attempts;
            CREATE FUNCTION menu_force_collision() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF nextval('menu_collision_attempts') = 1 THEN
                    INSERT INTO menus (code, name, category, price, image_path) VALUES (NEW.code, 'Pesaing', 'Nasi Kotak', 1000, 'menu/pesaing.webp');
                END IF;
                RETURN NEW;
            END $$;
            CREATE TRIGGER menu_force_collision BEFORE INSERT ON menus FOR EACH ROW EXECUTE FUNCTION menu_force_collision();
            SQL);

        $menu = app(MenuCatalog::class)->create(['name' => 'Nasi Bento Teriyaki', 'category' => 'Nasi Bento',
            'items' => ['Ayam Teriyaki'], 'price' => 30000, 'image_path' => 'menu/a.webp']);

        // 1st attempt + the trigger's own insert failed together (sequence values survive rollback), then the retry.
        $this->assertSame(3, (int) DB::scalar('SELECT last_value FROM menu_collision_attempts'));
        $this->assertSame('nasi-bento-teriyaki', $menu->code);
        $this->assertSame(0, DB::table('menus')->where('name', 'Pesaing')->count());
        $this->assertSame(36, Menu::count(), 'Transaksi luar tetap bisa dipakai setelah 23505.');
    }

    public function test_order_snapshot_label_is_limited_to_240_characters(): void
    {
        $base = ['name' => 'Paket Panjang', 'category' => 'Nasi Kotak', 'price' => 25000, 'image_path' => 'menu/a.webp'];
        $fits = ['items' => [str_repeat('a', 240 - mb_strlen('Nasi Kotak · '))]];
        $this->assertSame(240, mb_strlen(Menu::orderLabel('Nasi Kotak', $fits['items'], 'x')));
        app(MenuCatalog::class)->create($fits + $base);

        // A failed create removes its own upload, but never a file another menu (here the first one) still uses.
        $tooLong = ['items' => [str_repeat('a', 80), str_repeat('b', 80), str_repeat('c', 80)]];
        Storage::disk('catalog')->put('menu/a.webp', 'x');
        Storage::disk('catalog')->put('menu/b.webp', 'x');
        $this->assertThrows(fn () => app(MenuCatalog::class)->create($tooLong + ['image_path' => 'menu/b.webp'] + $base), ValidationException::class);
        $this->assertThrows(fn () => app(MenuCatalog::class)->create($tooLong + $base), ValidationException::class);
        Storage::disk('catalog')->assertMissing('menu/b.webp');
        Storage::disk('catalog')->assertExists('menu/a.webp');
        $this->assertSame('Gado-Gado · Gado-Gado', Menu::orderLabel('Gado-Gado', [], 'Gado-Gado'));
    }

    public function test_only_admins_on_the_admin_guard_with_two_factor_can_open_the_create_page(): void
    {
        $this->get('/admin/menus/create')->assertRedirect('/admin/login');
        $this->actingAs($this->customer)->get('/admin/menus/create')->assertRedirect('/admin/login');
        $this->actingAs($this->customer, 'admin')->get('/admin/menus/create')->assertForbidden();
        $this->asVerifiedAdmin()->get('/admin/menus/create')->assertOk()->assertSee('Tambah menu');
        $this->asVerifiedAdmin()->get('/admin/menus')->assertOk()->assertSee('Katalog Menu')->assertSee('12-2');
    }

    public function test_admin_creates_a_menu_and_non_admin_livewire_calls_are_denied(): void
    {
        $form = ['name' => 'Nasi Kotak Rendang', 'category' => 'Nasi Kotak', 'items' => ['Nasi Putih', 'Rendang'], 'price' => 32000, 'image_path' => $this->photo()];

        $this->actingAs($this->customer, 'admin');
        Livewire::test(CreateMenu::class)->assertForbidden();

        $this->actingAs($this->admin, 'admin');
        $page = Livewire::test(CreateMenu::class)->fillForm($form);
        $this->actingAs($this->customer, 'admin');
        $page->call('create')->assertForbidden();
        $this->assertSame(35, Menu::count());

        $this->actingAs($this->admin, 'admin');
        Livewire::test(CreateMenu::class)->fillForm(['price' => 0, 'category' => 'Pizza', 'name' => ' '] + $form)->call('create')
            ->assertHasFormErrors(['price', 'category', 'name']);
        Livewire::test(CreateMenu::class)->fillForm(['items' => [str_repeat('a', 120), str_repeat('b', 120)]] + $form)->call('create')
            ->assertHasFormErrors(['items']);
        Livewire::test(CreateMenu::class)->fillForm($form)->call('create')->assertHasNoFormErrors()->assertRedirect('/admin/menus');

        $menu = Menu::where('code', 'nasi-kotak-rendang')->sole();
        $this->assertSame([32000, ['Nasi Putih', 'Rendang']], [$menu->price, $menu->items]);
        $this->assertStringStartsWith('menu/', $menu->image_path);
        Storage::disk('catalog')->assertExists($menu->image_path);
        $this->assertSame(asset('images/'.$menu->image_path), $menu->image_url);
    }

    public function test_rollback_only_drops_an_untouched_seed_and_ignores_the_config_file(): void
    {
        $migration = $this->migration();
        $refuses = function (string $setup, string $reason) use ($migration) {
            DB::beginTransaction();
            try {
                DB::unprepared($setup);
                $this->assertThrows(fn () => $migration->down(), RuntimeException::class, $reason);
            } finally {
                DB::rollBack();
            }
        };
        $insert = "INSERT INTO menus (code, name, category, price, image_path) VALUES ('menu-baru', 'Menu Baru', 'Nasi Kotak', 1000, 'menu/a.webp');";
        $refuses($insert, 'ada menu baru (menu-baru)');
        // Raw SQL leaves updated_at untouched; the content comparison still catches it.
        $refuses("UPDATE menus SET price = 23000 WHERE code = '01-1';", 'menu 01-1 sudah diubah');
        $refuses("UPDATE menus SET items = '[]' WHERE code = '05-1';", 'menu 05-1 sudah diubah');
        $refuses("DELETE FROM menus WHERE code = '12-2';", 'menu awal sudah dihapus (12-2)');
        $refuses($insert." DELETE FROM menus WHERE code = 'menu-baru';", 'pernah ada menu baru yang kemudian dihapus (menu-baru)');
        $this->assertSame(35, Menu::count());

        config(['pricelist' => null]);
        $migration->down();
        $this->assertNull(DB::scalar("SELECT to_regclass('menus')"));
        $this->assertNull(DB::scalar("SELECT to_regclass('menu_codes')"));
        $migration->up();
        $this->assertSame(array_column($migration::SEED, 0), Menu::orderBy('id')->pluck('code')->all());
    }

    public function test_codes_of_deleted_menus_are_never_issued_again(): void
    {
        $catalog = app(MenuCatalog::class);
        $data = ['name' => 'Nasi Kotak Rendang', 'category' => 'Nasi Kotak', 'items' => ['Rendang'], 'price' => 32000, 'image_path' => 'menu/a.webp'];
        $first = $catalog->create($data);
        DB::table('menus')->where('id', $first->id)->delete();
        $this->assertSame('nasi-kotak-rendang-2', $catalog->create($data)->code);

        $columns = "INSERT INTO menus (code, name, category, price, image_path) VALUES";
        $this->assertSqlRejected("$columns ('nasi-kotak-rendang', 'Lagi', 'Nasi Kotak', 1000, 'menu/a.webp')", '23505', 'menu_codes_pkey');
        $this->assertSqlRejected("$columns ('10-2', 'Tumpeng baru', 'Tumpeng', 500000, 'menu/a.webp')", '23505', 'menu_codes_pkey',
            setup: "DELETE FROM menus WHERE code = '10-2';");
    }

    public function test_only_the_seeded_10_2_may_keep_a_null_price(): void
    {
        $tumpeng = Menu::where('code', '10-2')->sole();
        $tumpeng->update(['price' => 450000]);
        $tumpeng->update(['price' => null]);
        $this->assertNull($tumpeng->fresh()->price);

        $this->assertThrows(fn () => Menu::where('code', '01-1')->sole()->update(['price' => null]), ValidationException::class, 'Harga menu wajib diisi');
        $this->assertThrows(fn () => app(MenuCatalog::class)->create(['name' => 'Tanpa Harga', 'category' => 'Tumpeng', 'items' => [],
            'price' => null, 'image_path' => 'menu/a.webp']), ValidationException::class, 'Harga menu wajib diisi');
        $this->assertSame(22000, $this->legacyPrice('01-1'));

        // The shared form (also used by Osa's Edit page) only lets the 10-2 record leave the price empty.
        $priceRequired = fn (?Menu $record) => MenuResource::form(Schema::make(app(CreateMenu::class))->record($record))->getFlatFields()['price']->isRequired();
        $this->assertTrue($priceRequired(null));
        $this->assertTrue($priceRequired(Menu::where('code', '01-1')->sole()));
        $this->assertFalse($priceRequired($tumpeng->fresh()));
    }

    public function test_pages_fall_back_to_the_config_until_the_menus_migration_runs(): void
    {
        DB::unprepared('DROP TABLE menus; DROP TABLE menu_codes;');
        $this->assertFalse(Menu::tableExists());

        $this->get('/')->assertOk()->assertSee('Paket 01-1')->assertSee('Harga dikonfirmasi admin');
        $this->actingAs($this->customer)->get('/customer/catalog')->assertOk()->assertSee('id="paket-12-2"', false)
            ->assertSee(asset('images/pricelist/01-1.webp'));
        $this->get('/customer/calculator')->assertOk()->assertSee('Nasi Kotak · 01-1');
        $this->post('/customer/cart/items', ['package' => '01-1', 'quantity' => 2])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Nasi Kotak · '.implode(', ', config('pricelist.01-1.items')), session('shopping_cart')['01-1']['item']);

        $this->asVerifiedAdmin()->get('/admin')->assertOk()->assertDontSee('Katalog Menu');
        $this->asVerifiedAdmin()->get('/admin/menus/create')->assertForbidden();
    }

    public function test_create_form_rejects_bad_photos_and_prices(): void
    {
        $this->actingAs($this->admin, 'admin');
        $webp = file_get_contents(public_path('images/pricelist/01-1.webp'));
        $photos = [
            'svg' => UploadedFile::fake()->createWithContent('menu.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            'teks berekstensi png' => UploadedFile::fake()->createWithContent('menu.png', 'bukan gambar'),
            'webp di atas 2 MB' => UploadedFile::fake()->createWithContent('besar.webp', $webp.str_repeat("\0", 2100 * 1024)),
        ];
        foreach ($photos as $photo) {
            Livewire::test(CreateMenu::class)->fillForm(['image_path' => $photo] + $this->validForm())->call('create')
                ->assertHasFormErrors(['image_path']);
        }
        Livewire::test(CreateMenu::class)->fillForm(['image_path' => null] + $this->validForm())->call('create')->assertHasFormErrors(['image_path' => 'required']);
        foreach ([-5, 10000001, 1.5, 'abc', null] as $price) {
            Livewire::test(CreateMenu::class)->fillForm(['price' => $price] + $this->validForm())->call('create')->assertHasFormErrors(['price']);
        }
        $this->assertSame(35, Menu::count());
        $this->assertSame([], Storage::disk('catalog')->allFiles());
    }

    public function test_admin_with_an_unverified_two_factor_session_is_sent_back_to_login(): void
    {
        $this->actingAs($this->admin, 'admin')->get('/admin/menus/create')->assertRedirect(route('login'));
        $this->assertGuest('admin');
    }

    public function test_image_url_falls_back_when_the_photo_file_is_missing(): void
    {
        Storage::disk('catalog')->put('menu/ada.webp', 'x');
        $menu = app(MenuCatalog::class)->create(['name' => 'Bento Foto', 'category' => 'Nasi Bento', 'items' => [], 'price' => 25000, 'image_path' => 'menu/ada.webp']);
        $this->assertSame(asset('images/menu/ada.webp'), $menu->image_url);
        Storage::disk('catalog')->delete('menu/ada.webp');
        $this->assertSame(asset('images/dapur-villa/hero.webp'), $menu->image_url);
    }

    public function test_calculator_consultation_and_landing_link_use_the_database_catalogue(): void
    {
        config(['services.groq.key' => null]);
        Http::preventStrayRequests();
        Storage::disk('catalog')->put('menu/istimewa.webp', 'x');
        $menu = app(MenuCatalog::class)->create(['name' => 'Nasi Kotak Istimewa', 'category' => 'Nasi Kotak', 'items' => ['Iga Bakar'],
            'price' => 500000, 'image_path' => 'menu/istimewa.webp']);

        $this->get('/')->assertOk()->assertSee(route('customer.catalog', ['category' => 'Nasi Kotak', 'search' => 'Nasi Kotak Istimewa']).'#paket-'.$menu->code);
        $this->actingAs($this->customer)->get('/customer/calculator')->assertOk()->assertSee('Nasi Kotak · '.$menu->code);
        $this->post('/customer/consultation', ['event' => 'Acara keluarga', 'type' => 'Menu utama', 'guests' => 10, 'budget' => 10000000])
            ->assertOk()->assertSee('Nasi Kotak Istimewa')->assertSee(asset('images/menu/istimewa.webp'))
            ->assertSee(route('customer.catalog', ['category' => 'Nasi Kotak']).'#paket-'.$menu->code);
        $this->get('/customer/catalog?category=Nasi+Kotak&search=Nasi+Kotak+Istimewa')->assertOk()->assertSee('id="paket-'.$menu->code.'"', false);
    }

    public function test_consultation_compares_catalog_prices_and_only_accepts_eligible_groq_choices(): void
    {
        config(['services.groq.key' => 'test-groq-key']);
        Http::fake(['api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['ids' => ['01-1', '08-2', '08-2', 'unknown']])]]],
        ])]);
        $brief = ['event' => 'Rapat kantor', 'type' => 'Menu utama', 'guests' => 50, 'budget' => 700000, 'priority' => 'hemat'];
        $this->actingAs($this->customer)->post(route('customer.consultation.suggest'), $brief)
            ->assertOk()->assertSee('Urutan dibantu AI')->assertSee('Rp 12.000')
            ->assertSeeInOrder(['Estimasi 50 porsi', 'Rp 600.000', 'Sisa anggaran menu', 'Rp 100.000'])
            ->assertSee('name="package" value="08-2"', false)
            ->assertDontSee('name="package" value="01-1"', false)
            ->assertDontSee('name="package" value="unknown"', false);
        Http::assertSent(function ($request) {
            $payload = json_decode($request['messages'][1]['content'], true, flags: JSON_THROW_ON_ERROR);

            return $payload['acara']['priority'] === 'Sisakan anggaran'
                && isset($payload['menu']['08-2'])
                && !isset($payload['menu']['01-1'])
                && !isset($payload['menu']['08-2']['image_url']);
        });
        $this->post(route('customer.cart.add'), [
            'package' => '08-2', 'quantity' => 50, 'continue_to_cart' => 1,
        ])->assertRedirect(route('customer.cart.index'))->assertSessionHas('shopping_cart.08-2.quantity', 50);
    }

    public function test_consultation_has_budget_guidance_and_handles_tumpeng_as_a_quote(): void
    {
        config(['services.groq.key' => 'test-groq-key']);
        Http::fake(['api.groq.com/*' => Http::response([], 503)]);
        $brief = ['event' => 'Syukuran', 'type' => 'Menu utama', 'guests' => 50, 'budget' => 500000, 'priority' => 'variasi'];
        $this->actingAs($this->customer)->post(route('customer.consultation.suggest'), $brief)
            ->assertOk()->assertSee('mulai dari Rp 600.000')->assertDontSee('Tambah 50 porsi');
        $this->post(route('customer.consultation.suggest'), array_replace($brief, ['type' => 'Tumpeng']))
            ->assertOk()->assertSee('Tumpeng untuk acara Anda')->assertSee('jumlah sajian')
            ->assertDontSee('Estimasi 50 porsi')->assertDontSee('Tambah 50 porsi');
        Http::assertNothingSent();
        $this->post(route('customer.consultation.suggest'), array_replace($brief, ['budget' => 700000]))
            ->assertOk()->assertSee('Pilihan berdasarkan katalog')->assertSee('Tambah 50 porsi');
        Http::assertSentCount(1);
    }

    public function test_policy_uses_the_given_user_and_allows_only_admins(): void
    {
        $menu = Menu::firstOrFail();
        $this->assertTrue(Gate::forUser($this->admin)->allows('create', Menu::class));
        $this->assertTrue(Gate::forUser($this->admin)->allows('viewAny', Menu::class));
        $this->assertFalse(Gate::forUser($this->customer)->allows('create', Menu::class));
        // Update and delete are covered in depth by MenuUpdateTest and MenuDeleteTest.
        foreach (['update', 'delete'] as $ability) {
            $this->assertTrue(Gate::forUser($this->admin)->allows($ability, $menu), $ability);
            $this->assertFalse(Gate::forUser($this->customer)->allows($ability, $menu), $ability);
        }
        foreach (['forceDelete', 'restore', 'replicate'] as $ability) {
            $this->assertFalse(Gate::forUser($this->admin)->allows($ability, $menu), $ability);
        }
        $this->assertFalse(Gate::forUser($this->admin)->allows('deleteAny', Menu::class));
    }

    public function test_new_menu_reaches_the_customer_catalogue_and_old_orders_keep_their_snapshot(): void
    {
        $this->actingAs($this->customer)->post('/customer/cart/items', ['package' => '01-1', 'quantity' => 2])->assertRedirect();
        $this->post('/customer/cart/checkout', ['fulfillment' => 'pickup'])->assertRedirect();
        $old = Order::sole();
        $oldItem = $old->item;

        Storage::disk('catalog')->put('menu/rendang.webp', file_get_contents(public_path('images/pricelist/01-1.webp')));
        $menu = app(MenuCatalog::class)->create(['name' => 'Nasi Kotak Rendang', 'category' => 'Nasi Kotak',
            'items' => ['Nasi Putih', 'Rendang'], 'price' => 32000, 'image_path' => 'menu/rendang.webp']);
        Menu::where('code', '01-1')->sole()->update(['price' => 99000]);

        $this->get('/customer/catalog?category=Nasi+Kotak')->assertOk()->assertSee('Nasi Kotak Rendang')
            ->assertSee('id="paket-nasi-kotak-rendang"', false)->assertSee(asset('images/menu/rendang.webp'));
        $this->get('/customer/catalog?search=rendang')->assertOk()->assertSee('Nasi Kotak Rendang')->assertDontSee('id="paket-01-1"', false);
        $this->get('/')->assertOk()->assertSee('Nasi Kotak Rendang');

        $this->post('/customer/cart/items', ['package' => $menu->code, 'quantity' => 3])->assertRedirect();
        $this->post('/customer/cart/items', ['package' => 'tidak-ada', 'quantity' => 1])->assertSessionHasErrors('package');
        $this->post('/customer/cart/checkout', ['fulfillment' => 'pickup'])->assertRedirect();
        $this->assertSame('Nasi Kotak · Nasi Putih, Rendang', Order::latest('id')->firstOrFail()->item);

        $old->refresh();
        $this->assertSame($oldItem, $old->item);
        $this->assertSame('Nasi Kotak · '.implode(', ', $this->seedRow('01-1')[4]), $oldItem);
    }
}
