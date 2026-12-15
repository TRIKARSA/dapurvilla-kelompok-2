<?php
namespace App\Filament\Resources;

use App\Services\MenuCatalog;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Throwable;

class EditMenu extends EditRecord
{
    protected static string $resource = MenuResource::class;
    protected static ?string $title = 'Ubah Menu';

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(MenuCatalog::class)->update($record, $data);
        } catch (ValidationException $e) {
            // MenuCatalog already removed a new upload, so the form must point at the saved photo again.
            $this->refreshFormData(['image_path']);
            // Model and service messages use attribute names; the form fields live under data.*.
            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn ($messages, $key) => ["data.$key" => $messages])->all());
        } catch (Throwable $e) {
            report($e);
            // MenuCatalog removed the new photo and kept the saved one, so show the saved one again.
            $this->refreshFormData(['image_path']);
            Notification::make()->danger()->title('Gagal menyimpan perubahan. Data dan foto lama tetap dipakai.')->send();
            $this->halt(shouldRollbackDatabaseTransaction: true);
        }
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Menu berhasil diperbarui.';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
