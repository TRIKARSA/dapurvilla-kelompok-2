<?php
namespace App\Filament\Resources;

use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'pending' => Tab::make('Menunggu verifikasi')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('verified_at')->whereNull('rejection_reason')),
        ];
    }
}
