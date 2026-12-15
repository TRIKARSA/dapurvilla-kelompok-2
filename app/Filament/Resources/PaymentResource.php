<?php
namespace App\Filament\Resources;

use App\Models\Payment;
use App\Services\Store;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;
    protected static string | \BackedEnum | null $navigationIcon = Heroicon::OutlinedCreditCard;
    protected static ?int $navigationSort = 2;
    protected static ?string $pluralModelLabel = 'Pembayaran';

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id','desc')->columns([
            TextColumn::make('order.public_id')->label('UUID pesanan')->copyable(),TextColumn::make('amount')->money('IDR'),
            TextColumn::make('method')->label('Metode'),TextColumn::make('reference')->searchable()->label('Referensi'),
            TextColumn::make('verified_at')->dateTime()->label('Diverifikasi')->placeholder('Menunggu verifikasi'),
            TextColumn::make('rejection_reason')->label('Alasan penolakan')->placeholder('—'),
        ])->recordActions([
            Action::make('evidence')->label('Lihat bukti')->url(fn (Payment $record) => route('admin.payments.evidence',$record))->openUrlInNewTab()->visible(fn (Payment $record) => filled($record->evidence_path)),
            Action::make('verify')->label('Verifikasi')->requiresConfirmation()->visible(fn (Payment $record) => !$record->gateway_status && !$record->verified_at && !$record->rejection_reason)
                ->action(fn (Payment $record) => app(Store::class)->verify($record->id,auth()->user())),
            Action::make('reject')->label('Tolak bukti')->color('danger')->requiresConfirmation()
                ->form([Textarea::make('reason')->label('Alasan penolakan')->required()->maxLength(500)])
                ->visible(fn (Payment $record) => !$record->gateway_status && !$record->verified_at && !$record->rejection_reason)
                ->action(fn (Payment $record, array $data) => app(Store::class)->reject($record->id,auth()->user(),$data['reason'])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index'=>ListPayments::route('/')];
    }
}
