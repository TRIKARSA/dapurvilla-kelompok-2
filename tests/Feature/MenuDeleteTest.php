<?php

require_once __DIR__.'/MenuCatalogFixtures.php';

use App\Filament\Resources\ListMenus;
use App\Models\{Menu, Order};
use App\Services\MenuCatalog;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\{DB, Gate, Log, Storage};
use Livewire\Livewire;

final class MenuDeleteTest extends TestCase
{
    use MenuCatalogFixtures;

    private function list(): \Livewire\Features\SupportTesting\Testable
    {
        $this->actingAs($this->admin, 'admin');

        return Livewire::test(ListMenus::class);
    }

    private function deleteAction(Menu $menu): TestAction
    {
        return TestAction::make('delete')->table($menu);
    }

    // Access and authorization

    public function test_only_admins_may_delete(): void
    {
        $menu = $this->menu('12-2');
        $this->get('/admin/menus')->assertRedirect('/admin/login');
        $this->actingAs($this->customer)->get('/admin/menus')->assertRedirect('/admin/login');
        $this->actingAs($this->customer, 'admin')->get('/admin/menus')->assertForbidden();
        $this->actingAs($this->customer, 'admin');
        Livewire::test(ListMenus::class)->assertForbidden();

        // A page opened by an admin, then used by someone who is not: the server re-checks the policy.
        $page = $this->list()->assertActionVisible($this->deleteAction($menu));
        $this->actingAs($this->customer, 'admin');
        $page->assertActionHidden($this->deleteAction($menu));
        // The raw Livewire calls a browser could still send are ignored as well.
        $page->call('mountAction', 'delete', [], ['table' => true, 'recordKey' => (string) $menu->getKey()])->call('callMountedAction');
        $this->assertTrue(Menu::whereKey($menu->id)->exists());

        $this->assertTrue(Gate::forUser($this->admin)->allows('delete', $menu));
        $this->assertFalse(Gate::forUser($this->customer)->allows('delete', $menu));
        $this->assertFalse(Gate::forUser($this->admin)->allows('deleteAny', Menu::class), 'No bulk delete.');
    }

    // Deleting

    public function test_admin_confirms_or_cancels_and_a_deleted_menu_leaves_the_catalogue_for_good(): void
    {
        $menu = $this->menuWithUploadedPhoto('menu/rendang.webp', 'Nasi Kotak Rendang');
        $this->asVerifiedAdmin()->get('/admin/menus')->assertOk()->assertSee('Hapus');

        $page = $this->list()->mountAction($this->deleteAction($menu))->assertActionMounted($this->deleteAction($menu))
            ->assertMountedActionModalSee('Hapus menu Nasi Kotak Rendang?');
        $page->unmountAction();
        $this->assertTrue(Menu::whereKey($menu->id)->exists(), 'Cancelling keeps the menu.');

        $this->list()->callAction($this->deleteAction($menu))->assertHasNoActionErrors()->assertNotified('Menu berhasil dihapus.');
        $this->assertFalse(Menu::whereKey($menu->id)->exists());
        $this->assertSame([], $this->menuFiles());
        $this->assertSame(1, DB::table('menu_codes')->where('code', $menu->code)->count());

        $this->actingAs($this->customer)->get('/customer/catalog?search=rendang')->assertOk()->assertDontSee('id="paket-'.$menu->code.'"', false);
        $this->get('/')->assertOk()->assertDontSee('#paket-'.$menu->code, false);
        $this->get('/customer/calculator')->assertOk()->assertDontSee($menu->code);
        $this->post('/customer/cart/items', ['package' => $menu->code, 'quantity' => 1])->assertSessionHasErrors('package');

        // Neither the service nor raw SQL can hand the code out again.
        $again = app(MenuCatalog::class)->create(['name' => 'Nasi Kotak Rendang', 'category' => 'Nasi Kotak', 'items' => [],
            'price' => 30000, 'image_path' => 'pricelist/01-1.webp']);
        $this->assertSame('nasi-kotak-rendang-2', $again->code);
        app(MenuCatalog::class)->delete($this->menu('01-1'));
        $this->assertThrows(fn () => DB::transaction(fn () => DB::insert(
            "INSERT INTO menus (code, name, category, price, image_path) VALUES ('01-1', 'Lagi', 'Nasi Kotak', 1000, 'pricelist/01-1.webp')")),
            \Illuminate\Database\UniqueConstraintViolationException::class, 'menu_codes_pkey');
    }

    // Photos

    public function test_pricelist_and_shared_photos_are_kept(): void
    {
        $this->list()->callAction($this->deleteAction($this->menu('01-1')))->assertNotified('Menu berhasil dihapus.');
        Storage::disk('catalog')->assertExists('pricelist/01-1.webp');

        $first = $this->menuWithUploadedPhoto('menu/bersama.webp');
        $second = $this->menuWithUploadedPhoto('menu/bersama.webp', 'Nasi Bento Kedua');
        $this->list()->callAction($this->deleteAction($first))->assertNotified('Menu berhasil dihapus.');
        Storage::disk('catalog')->assertExists('menu/bersama.webp');
        $this->list()->callAction($this->deleteAction($second))->assertNotified('Menu berhasil dihapus.');
        Storage::disk('catalog')->assertMissing('menu/bersama.webp');
    }

    public function test_uploaded_photo_goes_only_after_the_commit(): void
    {
        $menu = $this->menuWithUploadedPhoto();
        DB::transaction(function () use ($menu) {
            app(MenuCatalog::class)->delete($menu);
            Storage::disk('catalog')->assertExists('menu/lama.webp');
        });
        Storage::disk('catalog')->assertMissing('menu/lama.webp');
    }

    public function test_failed_delete_keeps_the_menu_and_its_photo(): void
    {
        $menu = $this->menuWithUploadedPhoto();
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION menu_delete_fails() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN RAISE EXCEPTION 'hapus gagal (uji)'; END $$;
            CREATE TRIGGER menu_delete_fails BEFORE DELETE ON menus FOR EACH ROW EXECUTE FUNCTION menu_delete_fails();
            SQL);

        $this->list()->callAction($this->deleteAction($menu))->assertNotified('Gagal menghapus menu. Menu dan fotonya tetap tersimpan.');
        $this->assertTrue(Menu::whereKey($menu->id)->exists());
        $this->assertSame(['menu/lama.webp'], $this->menuFiles());
    }

    public function test_a_photo_that_cannot_be_removed_is_logged_and_the_delete_still_succeeds(): void
    {
        $menu = $this->menuWithUploadedPhoto();
        $disk = Mockery::mock(Storage::disk('catalog'))->makePartial();
        $disk->shouldReceive('delete')->with('menu/lama.webp')->andReturnFalse();
        Storage::set('catalog', $disk);
        Log::shouldReceive('warning')->once()->with('Foto menu tidak dapat dihapus.', ['path' => 'menu/lama.webp']);

        $this->list()->callAction($this->deleteAction($menu))->assertNotified('Menu berhasil dihapus.');
        $this->assertFalse(Menu::whereKey($menu->id)->exists());
    }

    // Orders and carts

    public function test_deleting_a_menu_never_touches_orders_and_old_carts_follow_the_documented_rules(): void
    {
        $order = $this->placePaidOrder();
        $before = $this->orderLedger();

        $this->actingAs($this->customer)->post('/customer/cart/items', ['package' => '01-2', 'quantity' => 2])->assertRedirect();
        $label = session('shopping_cart')['01-2']['item'];
        $this->list()->callAction($this->deleteAction($this->menu('01-1')))->assertNotified('Menu berhasil dihapus.');
        $this->list()->callAction($this->deleteAction($this->menu('01-2')))->assertNotified('Menu berhasil dihapus.');
        $this->assertEquals($before, $this->orderLedger());
        $this->assertSame('Nasi Kotak · '.implode(', ', config('pricelist.01-1.items')), $order->fresh()->item);

        // A cart line for a deleted menu: the quantity can no longer change, but the cart still checks out its snapshot.
        $this->actingAs($this->customer)->get('/customer/cart')->assertOk()->assertSee($label);
        $this->put('/customer/cart/items/01-2', ['quantity' => 5])->assertNotFound();
        $this->post('/customer/cart/checkout', ['fulfillment' => 'pickup'])->assertRedirect();
        $this->assertSame([$label, 2], [Order::latest('id')->first()->item, (int) Order::latest('id')->first()->quantity]);
    }
}
