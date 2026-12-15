<?php
namespace App\Filament\Resources;

use App\Models\Menu;
use App\Services\MenuCatalog;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Shared by Create (Nathan), Edit (Osa) and Delete (Galley). The form has no `code` field on purpose: codes never change. */
class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;
    protected static string | \BackedEnum | null $navigationIcon = Heroicon::OutlinedBookOpen;
    protected static ?int $navigationSort = 3;
    protected static ?string $modelLabel = 'menu';
    protected static ?string $pluralModelLabel = 'Katalog Menu';

    /** Hidden until the menus migration has run, so an unmigrated database does not break the panel. */
    public static function canAccess(): bool
    {
        return Menu::tableExists() && parent::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama menu')->required()->maxLength(120)
                ->rule('regex:/\S/')->validationMessages(['regex' => 'Nama menu tidak boleh kosong.']),
            Select::make('category')->label('Kategori')->required()
                ->options(array_combine(Menu::CATEGORIES, Menu::CATEGORIES))->in(Menu::CATEGORIES),
            TagsInput::make('items')->label('Isi paket')->placeholder('Ketik satu lauk lalu tekan Enter')
                ->helperText('Disimpan sebagai teks pesanan: kategori · isi paket, maksimal '.Menu::MAX_ORDER_LABEL.' karakter.')
                ->rules(['array', 'max:12'])->nestedRecursiveRules(['string', 'max:80'])
                ->validationMessages(['max' => 'Isi paket maksimal 12 item, masing-masing maksimal 80 karakter.'])
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get) {
                    if (mb_strlen(Menu::orderLabel($get('category'), (array) $value, $get('name'))) > Menu::MAX_ORDER_LABEL) {
                        $fail(Menu::orderLabelMessage());
                    }
                }),
            // Only the seeded 10-2 may be left empty ("Harga dikonfirmasi admin"); the database enforces the same rule.
            TextInput::make('price')->label('Harga per porsi')->prefix('Rp')
                ->required(fn (?Menu $record) => !$record?->allowsPriceOnRequest())
                ->helperText(fn (?Menu $record) => $record?->allowsPriceOnRequest() ? 'Kosongkan jika harga dikonfirmasi admin.' : null)
                ->numeric()->integer()->minValue(1)->maxValue(Menu::MAX_PRICE),
            FileUpload::make('image_path')->label('Foto menu')->required()
                ->disk('catalog')->directory('menu')->visibility('public')
                // On Edit the stored path comes back from the browser: only the record's own path is accepted.
                ->preventFilePathTampering()
                ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048)
                // The MIME check falls back to the extension for unrecognised content; this one needs a decodable image.
                ->rule('dimensions:min_width=1,min_height=1')->validationMessages(['dimensions' => 'File harus berupa gambar yang valid.'])
                ->helperText('JPG, PNG, atau WebP, maksimal 2 MB.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            ImageColumn::make('image_path')->label('Foto')->disk('catalog'),
            TextColumn::make('code')->label('Kode')->searchable(),
            TextColumn::make('name')->label('Nama')->searchable()->wrap(),
            TextColumn::make('category')->label('Kategori'),
            TextColumn::make('price')->label('Harga')->money('IDR')->placeholder('Dikonfirmasi admin'),
            TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i'),
        ])->recordActions([
            EditAction::make()->label('Ubah'),
            // Filament checks MenuPolicy::delete on the server before running this.
            DeleteAction::make()->label('Hapus')
                ->modalHeading(fn (Menu $record): string => "Hapus menu {$record->name}?")
                ->modalDescription('Menu hilang dari katalog pelanggan. Pesanan lama tetap utuh, dan kode menu tidak akan dipakai lagi.')
                ->successNotificationTitle('Menu berhasil dihapus.')
                ->failureNotificationTitle('Gagal menghapus menu. Menu dan fotonya tetap tersimpan.')
                ->using(function (Menu $record): bool {
                    try {
                        app(MenuCatalog::class)->delete($record);

                        return true;
                    } catch (\Throwable $e) {
                        report($e);

                        return false;
                    }
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMenus::route('/'), 'create' => CreateMenu::route('/create'), 'edit' => EditMenu::route('/{record}/edit')];
    }
}
