<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class MenuCatalog
{
    public const CODE_LENGTH = 40;
    private const ATTEMPTS = 5;
    /** An uploaded photo: one file directly in menu/, no subfolders or traversal (same shape as the DB CHECK). */
    private const UPLOAD_PATH = '#^menu/[A-Za-z0-9_-][A-Za-z0-9._-]*$#';

    /** Creates a menu with a unique, permanent code; the uploaded image is removed if nothing is saved. */
    public function create(array $data): Menu
    {
        try {
            for ($attempt = 1; ; $attempt++) {
                try {
                    // Each attempt is its own transaction (or savepoint inside an outer one), so after a
                    // 23505 the failed work is rolled back before the next attempt runs any query.
                    return DB::transaction(function () use ($data) {
                        // Without this, simultaneous creators all pick the same next suffix and keep colliding.
                        // Held until the surrounding transaction ends; the retry still covers writers that skip it.
                        DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['menus.code']);
                        $menu = new Menu($data);
                        $menu->code = $this->nextCode($data['name']);
                        $menu->save();

                        return $menu;
                    });
                } catch (UniqueConstraintViolationException $e) {
                    $codeTaken = str_contains($e->getMessage(), 'menu_codes_pkey') || str_contains($e->getMessage(), 'menus_code_key');
                    if (!$codeTaken || $attempt >= self::ATTEMPTS) throw $e;
                }
            }
        } catch (Throwable $e) {
            $this->deleteIfUnused($data['image_path'] ?? null);
            throw $e;
        }
    }

    /**
     * Updates a menu in one transaction; `code` never changes. A replaced photo is deleted only after the
     * commit, only from menu/ and only when no menu still uses it. On failure the menu keeps its old
     * photo and the freshly uploaded one is removed.
     */
    public function update(Menu $menu, array $data): Menu
    {
        $oldImage = $menu->image_path;
        $newImage = array_key_exists('image_path', $data) ? $data['image_path'] : $oldImage;
        if ($newImage !== $oldImage) $this->assertFreshUpload($newImage, $menu);

        try {
            DB::transaction(function () use ($menu, $data, $oldImage) {
                // Locks the row against a simultaneous delete or edit, and fails if it was already deleted.
                Menu::whereKey($menu->getKey())->lockForUpdate()->firstOrFail();
                $menu->update($data);
                if ($menu->image_path !== $oldImage) DB::afterCommit(fn () => $this->deleteIfUnused($oldImage));
            });
        } catch (Throwable $e) {
            $menu->setRawAttributes($menu->getRawOriginal(), true);
            if ($newImage !== $oldImage) $this->deleteIfUnused($newImage);
            throw $e;
        }

        return $menu;
    }

    /** A new photo must be a file this upload put in menu/, not a path borrowed from elsewhere. */
    private function assertFreshUpload(mixed $path, Menu $menu): void
    {
        $valid = is_string($path) && preg_match(self::UPLOAD_PATH, $path)
            && Storage::disk('catalog')->exists($path)
            && !Menu::where('image_path', $path)->whereKeyNot($menu->getKey())->exists();
        if (!$valid) throw ValidationException::withMessages(['image_path' => 'Foto tidak valid. Unggah ulang foto menu.']);
    }

    /**
     * Hard delete. The code stays in menu_codes, so it is never issued again; orders keep their text
     * snapshots because they have no link to menus. The photo is removed only after the commit.
     */
    public function delete(Menu $menu): void
    {
        $image = $menu->image_path;
        DB::transaction(function () use ($menu, $image) {
            $menu->delete();
            DB::afterCommit(fn () => $this->deleteIfUnused($image));
        });
    }

    /**
     * Never touches pricelist/ photos, paths outside menu/ or a file another menu still points to.
     * Never throws: it runs after a commit or while handling another error, and a leftover file is harmless.
     */
    private function deleteIfUnused(mixed $path): void
    {
        try {
            if (!is_string($path) || !preg_match(self::UPLOAD_PATH, $path) || Menu::where('image_path', $path)->exists()) return;
            if (!Storage::disk('catalog')->delete($path)) Log::warning('Foto menu tidak dapat dihapus.', ['path' => $path]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * First never-issued code: slug, slug-2, slug-3, ... always at most 40 characters including the suffix.
     * Checks menu_codes, not menus, so the code of a deleted menu is never handed out again.
     */
    public function nextCode(string $name): string
    {
        $slug = Str::slug($name) ?: 'menu';
        for ($n = 1; ; $n++) {
            $code = static::candidate($slug, $n);
            if (!DB::table('menu_codes')->where('code', $code)->exists()) return $code;
            if ($n > 100_000) throw new RuntimeException('Tidak menemukan kode menu yang tersedia.');
        }
    }

    public static function candidate(string $slug, int $n): string
    {
        if ($n === 1) return rtrim(substr($slug, 0, self::CODE_LENGTH), '-');
        $suffix = '-'.$n;

        return rtrim(substr($slug, 0, self::CODE_LENGTH - strlen($suffix)), '-').$suffix;
    }
}
