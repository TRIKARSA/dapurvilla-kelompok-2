<?php

require_once __DIR__.'/MenuCatalogFixtures.php';

use App\Models\Menu;
use App\Services\MenuCatalog;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\{DB, Gate, Storage};
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use App\Filament\Resources\EditMenu;

final class MenuUpdateTest extends TestCase
{
    use MenuCatalogFixtures;

    // A. Access and authorization

    public function test_admin_with_verified_two_factor_opens_the_edit_page_and_others_cannot(): void
    {
        $url = '/admin/menus/'.$this->menu()->getRouteKey().'/edit';
        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs($this->customer)->get($url)->assertRedirect('/admin/login');
        $this->actingAs($this->customer, 'admin')->get($url)->assertForbidden();
        $this->asVerifiedAdmin()->get($url)->assertOk()->assertSee('Ubah Menu')->assertDontSee('name="data.code"', false);
        $this->edit($this->menu())->assertSchemaStateSet(['name' => 'Nasi Putih · Ayam Bakar Paha Utuh', 'category' => 'Nasi Kotak', 'price' => 22000], 'form');
        $this->asVerifiedAdmin()
            // The list is sorted newest first, so the last seeded menu is on the first page.
            ->get('/admin/menus')->assertOk()->assertSee('/admin/menus/'.$this->menu('12-2')->getRouteKey().'/edit');
    }

    public function test_non_admin_livewire_calls_cannot_open_or_save(): void
    {
        $menu = $this->menu();
        $this->actingAs($this->customer, 'admin');
        Livewire::test(EditMenu::class, ['record' => $menu->getRouteKey()])->assertForbidden();

        $page = $this->edit($menu)->fillForm(['name' => 'Diubah Penyusup']);
        $this->actingAs($this->customer, 'admin');
        $page->call('save')->assertForbidden();
        $this->assertSame('Nasi Putih · Ayam Bakar Paha Utuh', $menu->fresh()->name);

        $this->assertTrue(Gate::forUser($this->admin)->allows('update', $menu));
        $this->assertFalse(Gate::forUser($this->customer)->allows('update', $menu));
        $this->assertFalse(Gate::forUser($this->admin)->allows('deleteAny', Menu::class), 'No bulk delete.');
    }

    // B. Updating data

    public function test_admin_updates_name_category_items_and_price_and_the_code_stays(): void
    {
        $menu = $this->menu();
        $this->edit($menu)->fillForm(['name' => 'Nasi Kotak Ayam Bakar Spesial', 'category' => 'Nasi Box Thinwall',
            'items' => ['Nasi Putih', 'Ayam Bakar', 'Sambal'], 'price' => 27500])
            ->call('save')->assertHasNoFormErrors()->assertNotified('Menu berhasil diperbarui.')->assertRedirect('/admin/menus');

        $menu->refresh();
        $this->assertSame(['01-1', 'Nasi Kotak Ayam Bakar Spesial', 'Nasi Box Thinwall', ['Nasi Putih', 'Ayam Bakar', 'Sambal'], 27500, 'pricelist/01-1.webp'],
            [$menu->code, $menu->name, $menu->category, $menu->items, $menu->price, $menu->image_path]);
        $this->assertSame(1, DB::table('menu_codes')->where('code', '01-1')->count());
        $this->assertSame(0, DB::table('menu_codes')->where('code', 'like', 'nasi-kotak-ayam-bakar-spesial%')->count());

        $this->actingAs($this->customer)->get('/customer/catalog?category=Nasi+Box+Thinwall')->assertOk()
            ->assertSeeInOrder(['id="paket-01-1"', 'Nasi Kotak Ayam Bakar Spesial', 'Rp 27.500', '/ porsi'], false);
    }

    public function test_only_10_2_may_keep_or_receive_a_null_price(): void
    {
        $this->edit($this->menu('10-2'))->fillForm(['name' => 'Tumpeng Nasi Kuning', 'price' => null])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['Tumpeng Nasi Kuning', null], [$this->menu('10-2')->name, $this->menu('10-2')->price]);
        $this->edit($this->menu('10-2'))->fillForm(['price' => 450000])->call('save')->assertHasNoFormErrors();
        $this->assertSame(450000, $this->menu('10-2')->price);
        $this->edit($this->menu('10-2'))->fillForm(['price' => null])->call('save')->assertHasNoFormErrors();
        $this->assertNull($this->menu('10-2')->price);

        $this->edit($this->menu('01-1'))->fillForm(['price' => null])->call('save')->assertHasFormErrors(['price' => 'required']);
        $this->edit($this->menu('01-1'))->fillForm(['price' => 0])->call('save')->assertHasFormErrors(['price']);
        $this->edit($this->menu('01-1'))->fillForm(['price' => 10000001])->call('save')->assertHasFormErrors(['price']);
        $this->assertThrows(fn () => app(MenuCatalog::class)->update($this->menu('01-1'), ['price' => null]), ValidationException::class, 'Harga menu wajib diisi');
        $this->assertSame(22000, $this->menu('01-1')->price);
    }

    public function test_items_and_the_order_label_limits_are_enforced(): void
    {
        $page = fn (array $items) => $this->edit($this->menu())->fillForm(['items' => $items])->call('save');
        $page(array_fill(0, 13, 'Lauk'))->assertHasFormErrors(['items']);
        $page([str_repeat('a', 81)])->assertHasFormErrors(['items.0']);
        // 4 items of 60 characters pass the per-item limits but make "Nasi Kotak · ..." longer than 240.
        $page(array_fill(0, 4, str_repeat('b', 60)))->assertHasFormErrors(['items']);
        $page(array_fill(0, 12, str_repeat('c', 15)))->assertHasNoFormErrors();
        $this->assertCount(12, $this->menu()->items);
    }

    // C. Photos

    public function test_unchanged_photo_is_kept(): void
    {
        $menu = $this->menuWithUploadedPhoto();
        $this->edit($menu)->fillForm(['name' => 'Nasi Bento Baru'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('menu/lama.webp', $menu->fresh()->image_path);
        $this->assertSame(['menu/lama.webp'], $this->menuFiles());
    }

    public function test_replaced_uploaded_photo_is_deleted_only_after_the_update_commits(): void
    {
        $menu = $this->menuWithUploadedPhoto();
        $this->edit($menu)->set('data.image_path', [])->fillForm(['image_path' => $this->upload()])->call('save')->assertHasNoFormErrors();

        $new = $menu->fresh()->image_path;
        $this->assertNotSame('menu/lama.webp', $new);
        $this->assertStringStartsWith('menu/', $new);
        $this->assertSame([$new], $this->menuFiles());
        $this->assertSame(asset('images/'.$new), $menu->fresh()->image_url);

        // Still inside an open transaction the old file survives; it goes once that transaction commits.
        $other = $this->menuWithUploadedPhoto('menu/kedua.webp');
        Storage::disk('catalog')->put('menu/pengganti.webp', $this->photo);
        DB::transaction(function () use ($other) {
            app(MenuCatalog::class)->update($other, ['image_path' => 'menu/pengganti.webp']);
            Storage::disk('catalog')->assertExists('menu/kedua.webp');
        });
        Storage::disk('catalog')->assertMissing('menu/kedua.webp');
    }

    public function test_failed_update_keeps_the_old_photo_and_removes_the_new_upload(): void
    {
        $menu = $this->menuWithUploadedPhoto();
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION menu_update_fails() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN RAISE EXCEPTION 'update gagal (uji)'; END $$;
            CREATE TRIGGER menu_update_fails BEFORE UPDATE ON menus FOR EACH ROW EXECUTE FUNCTION menu_update_fails();
            SQL);

        $page = $this->edit($menu)->set('data.image_path', [])->fillForm(['name' => 'Tidak Tersimpan', 'image_path' => $this->upload()])->call('save')
            ->assertNotified('Gagal menyimpan perubahan. Data dan foto lama tetap dipakai.')->assertNoRedirect();

        $this->assertSame(['Nasi Bento Lama', 'menu/lama.webp'], [$menu->fresh()->name, $menu->fresh()->image_path]);
        $this->assertSame(['menu/lama.webp'], $this->menuFiles(), 'Foto lama tetap ada, foto baru dibersihkan.');
        $this->assertSame(['menu/lama.webp'], array_values($page->get('data.image_path')), 'Form kembali menunjuk foto lama.');
    }

    public function test_photo_upload_rejected_by_the_model_is_removed_and_the_form_points_back_to_the_saved_photo(): void
    {
        $menu = $this->menuWithUploadedPhoto();
        // Only the model's own check stops this label: it is the last line of defence behind the form rules.
        $page = $this->edit($menu)->set('data.image_path', [])->fillForm(['image_path' => $this->upload()]);
        Menu::saving(fn (Menu $saving) => $saving->name === 'Ditolak Model'
            ? throw \Illuminate\Validation\ValidationException::withMessages(['name' => 'Ditolak model (uji).']) : null);
        $page->fillForm(['name' => 'Ditolak Model'])->call('save')->assertHasErrors(['data.name']);

        $this->assertSame(['Nasi Bento Lama', 'menu/lama.webp'], [$menu->fresh()->name, $menu->fresh()->image_path]);
        $this->assertSame(['menu/lama.webp'], $this->menuFiles());
        $this->assertSame(['menu/lama.webp'], array_values($page->get('data.image_path')));
    }

    public function test_pricelist_photos_are_never_deleted(): void
    {
        $this->edit($this->menu())->set('data.image_path', [])->fillForm(['image_path' => $this->upload()])->call('save')->assertHasNoFormErrors();
        $this->assertStringStartsWith('menu/', $this->menu()->image_path);
        Storage::disk('catalog')->assertExists('pricelist/01-1.webp');
    }

    public function test_photo_shared_by_two_menus_survives_editing_one_of_them(): void
    {
        $first = $this->menuWithUploadedPhoto('menu/bersama.webp');
        $second = app(MenuCatalog::class)->create(['name' => 'Nasi Bento Kedua', 'category' => 'Nasi Bento', 'items' => [],
            'price' => 31000, 'image_path' => 'menu/bersama.webp']);

        $this->edit($first)->set('data.image_path', [])->fillForm(['image_path' => $this->upload()])->call('save')->assertHasNoFormErrors();
        Storage::disk('catalog')->assertExists('menu/bersama.webp');
        $this->assertSame('menu/bersama.webp', $second->fresh()->image_path);

        $this->edit($second->fresh())->set('data.image_path', [])->fillForm(['image_path' => $this->upload('lagi.webp')])->call('save')->assertHasNoFormErrors();
        Storage::disk('catalog')->assertMissing('menu/bersama.webp');
    }

    public function test_tampered_and_traversal_photo_paths_are_rejected(): void
    {
        $menu = $this->menuWithUploadedPhoto();
        $other = $this->menuWithUploadedPhoto('menu/milik-lain.webp');
        foreach (['menu/milik-lain.webp', 'pricelist/01-2.webp', '../../.env', 'menu/../../../.env', 'menu/tidak-ada.webp'] as $path) {
            $this->edit($menu)->set('data.image_path', ['tampered' => $path])->call('save')->assertHasFormErrors(['image_path']);
        }
        $this->assertSame('menu/lama.webp', $menu->fresh()->image_path);
        $this->assertSame('menu/milik-lain.webp', $other->fresh()->image_path);
        $this->assertSame(['menu/lama.webp', 'menu/milik-lain.webp'], $this->menuFiles());

        // The service refuses the same paths even when the form layer is bypassed.
        foreach (['menu/milik-lain.webp', 'pricelist/01-2.webp', 'menu/../../.env', 'menu/tidak-ada.webp', null] as $path) {
            $this->assertThrows(fn () => app(MenuCatalog::class)->update($menu->fresh(), ['image_path' => $path]), ValidationException::class, 'Foto tidak valid');
        }
        $this->assertSame(['menu/lama.webp', 'menu/milik-lain.webp'], $this->menuFiles());
    }

    // D. Orders keep their snapshots

    public function test_editing_a_menu_never_rewrites_orders_payments_or_documents(): void
    {
        $order = $this->placePaidOrder();
        $before = $this->orderLedger();

        $this->edit($this->menu())->set('data.image_path', [])->fillForm(['name' => 'Nama Baru', 'category' => 'Nasi Bento',
            'items' => ['Lauk Baru'], 'price' => 99000, 'image_path' => $this->upload()])->call('save')->assertHasNoFormErrors();

        $this->assertEquals($before, $this->orderLedger());
        $this->assertSame('Nasi Kotak · '.implode(', ', config('pricelist.01-1.items')), $order->fresh()->item);
    }

    // E. Two admins at once

    public function test_a_stale_edit_form_cannot_point_back_to_a_replaced_photo(): void
    {
        $menu = $this->menuWithUploadedPhoto();
        $stale = $this->edit($menu);
        $this->edit($menu)->set('data.image_path', [])->fillForm(['image_path' => $this->upload()])->call('save')->assertHasNoFormErrors();
        $new = $menu->fresh()->image_path;

        // The record is reloaded on every request, so the deleted old path no longer counts as the record's own.
        $stale->fillForm(['name' => 'Simpanan Lama'])->call('save')->assertHasFormErrors(['image_path']);
        $this->assertSame([$new, 'Nasi Bento Lama'], [$menu->fresh()->image_path, $menu->fresh()->name]);
        $this->assertSame([$new], $this->menuFiles());
    }

    public function test_updating_a_menu_deleted_meanwhile_fails_and_removes_the_new_upload(): void
    {
        $menu = $this->menuWithUploadedPhoto();
        app(MenuCatalog::class)->delete($this->menu($menu->code));
        Storage::disk('catalog')->put('menu/baru.webp', $this->photo);

        $this->assertThrows(fn () => app(MenuCatalog::class)->update($menu, ['name' => 'Hidup Lagi', 'image_path' => 'menu/baru.webp']), ModelNotFoundException::class);
        $this->assertSame([], $this->menuFiles());
        $this->assertSame(0, Menu::whereKey($menu->id)->count());
    }
}
