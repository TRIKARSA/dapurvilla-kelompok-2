<?php
namespace App\Filament\Resources;

use App\Models\Order;
use App\Services\Store;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;
    protected static string | \BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;
    protected static ?int $navigationSort = 1;
    protected static ?string $pluralModelLabel = 'Pesanan';

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->recordUrl(fn (Order $record) => $record->public_id ? static::getUrl('view', ['record' => $record]) : null)
            ->columns([
            TextColumn::make('public_id')->label('UUID pesanan')->copyable()->visible(fn () => Order::supportsPublicIds())
                ->searchable(query: function (Builder $query, string $search): Builder {
                    if (!Order::supportsPublicIds()) return $query->whereRaw('1 = 0');
                    $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';

                    return $query->whereRaw('CAST(public_id AS TEXT) ILIKE ?', [$term]);
                }),
            TextColumn::make('customer.name')->label('Pelanggan')->searchable(),
            TextColumn::make('item')->label('Pesanan')->searchable(), TextColumn::make('quantity')->label('Jumlah'),
            TextColumn::make('fulfillment')->label('Pemenuhan'),
            TextColumn::make('address')->label('Alamat')->wrap(),
            TextColumn::make('status')->formatStateUsing(fn ($state) => Store::STATUSES[$state][0]),
            TextColumn::make('payment_status')->label('Pembayaran')->formatStateUsing(fn ($state) => Store::PAYMENTS[$state]),
            TextColumn::make('total')->money('IDR'),
        ])->recordActions([
            ...array_map(static function (string $target): Action {
                $action = Action::make($target)->label(Store::STATUSES[$target][0])
                    ->visible(fn (Order $record) => $record->adminNext() === $target)
                    ->requiresConfirmation()
                    ->action(fn (Order $record, array $data) => $target === 'confirmed'
                        ? app(Store::class)->confirm($record,auth()->user(),$data['price'],$data['delivery_fee'] ?? 0,$data['discount'] ?? 0)
                        : app(Store::class)->move($record,auth()->user(),$target));
                if ($target === 'confirmed') {
                    $action->schema([
                        TextInput::make('price')->label('Harga akhir per unit (Rp)')
                            ->integer()->minValue(1)->maxValue(1000000000)->required(),
                        TextInput::make('delivery_fee')->label('Biaya antar (Rp)')->integer()->minValue(0)->maxValue(1000000000)->default(0),
                        TextInput::make('discount')->label('Diskon (Rp)')->integer()->minValue(0)->maxValue(1000000000)->default(0),
                    ]);
                }
                return $action;
            }, ['confirmed','processing','ready','shipped','delivered','completed']),
            Action::make('cancel')->label('Batalkan')->requiresConfirmation()
                ->visible(fn (Order $record) => in_array($record->status,['pending','confirmed'],true))
                ->action(fn (Order $record) => app(Store::class)->move($record,auth()->user(),'cancelled')),
            Action::make('refund')->label('Catat pengembalian')->requiresConfirmation()
                ->visible(fn (Order $record) => in_array($record->payment_status,['paid','partially_paid'],true))
                ->schema([TextInput::make('reference')->label('Referensi pengembalian dana')->maxLength(120)->required()])
                ->action(fn (Order $record,array $data) => app(Store::class)->refund($record,auth()->user(),$data['reference'])),
            Action::make('detail')->label('Riwayat & dokumen')
                ->visible(fn (Order $record) => filled($record->public_id))
                ->url(fn (Order $record) => $record->public_id ? static::getUrl('view', ['record' => $record]) : null),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListOrders::route('/'), 'view' => ViewOrder::route('/{record}')];
    }
}
