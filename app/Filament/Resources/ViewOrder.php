<?php

namespace App\Filament\Resources;

use App\Models\Document;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected string $view = 'filament.pages.order-detail';

    public function getTitle(): string
    {
        return 'Pesanan '.$this->getRecord()->getRouteKey();
    }

    protected function getViewData(): array
    {
        $order = $this->getRecord()->loadMissing('customer');

        return [
            'order' => $order,
            'history' => DB::table('order_history')->where('order_id', $order->id)->orderBy('id')->get(),
            'documents' => Document::where('order_id', $order->id)->orderBy('id')->get(),
            'payments' => $order->payments()->orderBy('id')->get(),
            'refund' => DB::table('refunds')->where('order_id', $order->id)->first(),
        ];
    }
}
