<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * One catalogue package. Integration contract for Update (Osa) and Delete (Galley): docs/KATALOG-MENU.md.
 * `code` is set once by App\Services\MenuCatalog::create() and can never change (model hook + DB trigger).
 */
class Menu extends Model
{
    public const CATEGORIES = ['Nasi Kotak', 'Nasi Box Thinwall', 'Nasi Bento', 'Tumpeng', 'Snack Box', 'Gado-Gado'];
    public const MAX_PRICE = 10_000_000;
    /** orders.item is varchar(240) and stores this label as the order snapshot. */
    public const MAX_ORDER_LABEL = 240;
    /** The seeded Tumpeng whose price is confirmed by the admin; the only menu allowed a NULL price (menus_price_rule). */
    public const PRICE_ON_REQUEST_CODE = '10-2';

    protected $fillable = ['name', 'category', 'items', 'price', 'image_path'];
    protected $casts = ['items' => 'array', 'price' => 'integer'];

    protected static function booted(): void
    {
        static::updating(function (Menu $menu) {
            if ($menu->isDirty('code')) throw new LogicException('Kode menu tidak dapat diubah.');
        });
        static::saving(function (Menu $menu) {
            if ($menu->price === null && !$menu->allowsPriceOnRequest()) {
                throw ValidationException::withMessages(['price' => 'Harga menu wajib diisi.']);
            }
            if (mb_strlen(static::orderLabel($menu->category, $menu->items ?? [], $menu->name)) > static::MAX_ORDER_LABEL) {
                throw ValidationException::withMessages(['items' => static::orderLabelMessage()]);
            }
        });
    }

    /** The text copied into orders.item when this menu is ordered; old orders keep their copy. */
    public static function orderLabel(?string $category, array $items, ?string $name): string
    {
        $items = array_values(array_filter(array_map(fn ($item) => trim((string) $item), $items), 'strlen'));

        return $category.' · '.($items ? implode(', ', $items) : $name);
    }

    /** Only the existing seeded 10-2 may stay without a price; new menus never can. */
    public function allowsPriceOnRequest(): bool
    {
        return $this->exists && $this->getOriginal('code') === static::PRICE_ON_REQUEST_CODE;
    }

    public static function orderLabelMessage(): string
    {
        return 'Kategori dan isi paket terlalu panjang untuk disimpan sebagai pesanan (maksimal '.static::MAX_ORDER_LABEL.' karakter). Persingkat isi paket.';
    }

    public function getImageUrlAttribute(): string
    {
        return Storage::disk('catalog')->exists($this->image_path)
            ? asset('images/'.$this->image_path)
            : asset('images/dapur-villa/hero.webp');
    }

    /** False until the menus migration has run; per request, reset between tests. */
    public static function tableExists(): bool
    {
        return once(fn () => (bool) DB::scalar("SELECT to_regclass('menus') IS NOT NULL"));
    }

    /** The catalogue in the array shape the customer pages use: code => package. */
    public static function catalog(): array
    {
        // Databases that have not run the menus migration yet keep working from the legacy config.
        if (!static::tableExists()) return static::legacyCatalog();

        return static::query()->orderBy('id')->get()->mapWithKeys(fn (Menu $menu) => [$menu->code => [
            'name' => $menu->name, 'category' => $menu->category, 'items' => $menu->items,
            'price' => $menu->price, 'image_url' => $menu->image_url,
        ]])->all();
    }

    private static function legacyCatalog(): array
    {
        return collect(config('pricelist', []))->map(fn (array $package, string $code) => $package + [
            'name' => implode(' · ', array_slice($package['items'], 0, 2)) ?: $package['category'],
            'image_url' => asset("images/pricelist/$code.webp"),
        ])->all();
    }
}
