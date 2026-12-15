<?php
namespace App\Filament\Resources;

use App\Services\MenuCatalog;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;

class CreateMenu extends CreateRecord
{
    protected static string $resource = MenuResource::class;
    protected static ?string $title = 'Tambah menu';

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(MenuCatalog::class)->create($data);
        } catch (UniqueConstraintViolationException) {
            // MenuCatalog already removed the stored photo, so ask for it again.
            $this->data['image_path'] = [];
            Notification::make()->danger()->title('Gagal menyimpan menu. Unggah ulang foto, lalu coba lagi.')->send();
            $this->halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
