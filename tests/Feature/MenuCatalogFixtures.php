<?php

use App\Filament\Resources\EditMenu;
use App\Models\{Menu, Order, Payment, User};
use App\Services\{AccountSignIn, MenuCatalog, Store};
use Illuminate\Foundation\Testing\DatabaseTransactionsManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Storage};
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/** Shared setup for MenuUpdateTest and MenuDeleteTest: a throwaway schema with the real migrations and a fake catalog disk. */
trait MenuCatalogFixtures
{
    private User $admin;
    private User $customer;
    private string $photo;

    protected function setUp(): void
    {
        parent::setUp();
        // Like Laravel's DatabaseTransactions trait: the wrapping test transaction must not hold back
        // DB::afterCommit() callbacks, otherwise "delete the photo after commit" never runs here.
        $manager = new DatabaseTransactionsManager([null]);
        $this->app->instance('db.transactions', $manager);
        DB::connection()->setTransactionManager($manager);
        DB::beginTransaction();
        $schema = 'menu_crud_'.bin2hex(random_bytes(8));
        DB::statement("CREATE SCHEMA $schema");
        DB::statement("SET LOCAL search_path TO $schema");
        DB::unprepared(file_get_contents(database_path('store.sql')));
        foreach (['2026_12_15_000004_add_two_factor_authentication', '2026_12_15_000005_add_midtrans_payments',
            '2026_12_15_000006_add_order_public_ids', '2026_12_16_000007_create_menus'] as $migration) {
            (require database_path("migrations/$migration.php"))->up();
        }
        Storage::fake('catalog');
        Storage::fake('local');
        $this->photo = file_get_contents(public_path('images/pricelist/01-1.webp'));
        foreach (['01-1', '01-2', '10-2'] as $code) Storage::disk('catalog')->put("pricelist/$code.webp", $this->photo);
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

    private function menu(string $code = '01-1'): Menu
    {
        return Menu::where('code', $code)->sole();
    }

    private function upload(string $name = 'baru.webp'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $this->photo);
    }

    // The photo field holds one file: in the browser the saved photo is removed before a new one is uploaded,
    // which is why the tests clear data.image_path before filling in a new upload.
    private function edit(Menu $menu): Testable
    {
        $this->actingAs($this->admin, 'admin');

        return Livewire::test(EditMenu::class, ['record' => $menu->getRouteKey()]);
    }

    private function asVerifiedAdmin(): static
    {
        return $this->actingAs($this->admin, 'admin')->withSession(['two_factor_verified' => app(AccountSignIn::class)->sessionProof($this->admin)]);
    }

    /** A menu whose photo was uploaded earlier, i.e. lives in menu/. */
    private function menuWithUploadedPhoto(string $path = 'menu/lama.webp', string $name = 'Nasi Bento Lama'): Menu
    {
        Storage::disk('catalog')->put($path, $this->photo);

        return app(MenuCatalog::class)->create(['name' => $name, 'category' => 'Nasi Bento',
            'items' => ['Ayam Teriyaki'], 'price' => 30000, 'image_path' => $path]);
    }

    private function menuFiles(): array
    {
        return Storage::disk('catalog')->files('menu');
    }

    /** A confirmed, paid order for 3 × menu 01-1, so payments and documents exist too. */
    private function placePaidOrder(): Order
    {
        $this->actingAs($this->customer)->post('/customer/cart/items', ['package' => '01-1', 'quantity' => 3])->assertRedirect();
        $this->post('/customer/cart/checkout', ['fulfillment' => 'pickup'])->assertRedirect();
        $order = Order::sole();
        app(Store::class)->move($order, $this->admin, 'confirmed', 22000);
        $this->post('/orders/'.$order->public_id.'/payments', ['amount' => 66000, 'method' => 'Transfer', 'reference' => 'BANK-7',
            'evidence' => UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n%%EOF")])->assertRedirect();
        app(Store::class)->verify(Payment::sole()->id, $this->admin);
        $this->assertNotEmpty(DB::table('documents')->get());
        $this->assertSame(22000, (int) $order->fresh()->unit_price);

        return $order;
    }

    /** Every row of the order-side tables, to compare before and after a catalogue change. */
    private function orderLedger(): array
    {
        return collect(['orders', 'order_history', 'payments', 'refunds', 'documents'])
            ->mapWithKeys(fn ($table) => [$table => DB::table($table)->orderBy('id')->get()->toArray()])->all();
    }
}
