<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Models\Payment;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.dashboard';

    public function getHeader(): View
    {
        return view('filament.pages.dashboard-header', ['date' => today()->locale('id')]);
    }

    protected function getViewData(): array
    {
        $today = today();
        $tomorrow = $today->copy()->addDay()->toIso8601String();
        $production = Order::whereIn('status', ['confirmed', 'processing', 'ready'])
            ->where('scheduled_at', '>=', $today->toIso8601String())->where('scheduled_at', '<', $tomorrow);

        $verified = Payment::whereNotNull('verified_at');
        $paidPerOrder = (clone $verified)->select('order_id')->selectRaw('SUM(amount) AS paid')->groupBy('order_id');
        $balance = DB::table('orders')->leftJoinSub($paidPerOrder, 'verified', 'orders.id', '=', 'verified.order_id')
            ->whereNotNull('orders.total')->where('orders.status', '!=', 'cancelled')->where('orders.payment_status', '!=', 'refunded')
            ->selectRaw('COALESCE(SUM(GREATEST(orders.total - COALESCE(verified.paid, 0), 0)), 0) AS balance')->value('balance');

        $days = request()->query('period') === '30' ? 30 : 7;
        $start = $today->copy()->subDays($days - 1);
        $inflows = (clone $verified)->where('verified_at', '>=', $start->toIso8601String())
            ->where('verified_at', '<', $tomorrow)->get(['verified_at', 'amount'])
            ->groupBy(fn (Payment $payment) => $payment->verified_at->timezone(config('app.timezone'))->toDateString());
        $refunds = DB::table('refunds')->where('created_at', '>=', $start->toIso8601String())
            ->where('created_at', '<', $tomorrow)->get(['created_at', 'amount'])
            ->groupBy(fn ($refund) => \Illuminate\Support\Carbon::parse($refund->created_at)->timezone(config('app.timezone'))->toDateString());
        $cashflow = collect(range(0, $days - 1))->map(function (int $offset) use ($start, $inflows, $refunds): array {
            $date = $start->copy()->addDays($offset)->locale('id');
            return [
                'label' => $date->translatedFormat('j M'),
                'in' => $inflows->get($date->toDateString(), collect())->sum('amount'),
                'out' => $refunds->get($date->toDateString(), collect())->sum('amount'),
            ];
        });


        return [
            'metrics' => [
                'Pesanan masuk hari ini' => Order::where('created_at', '>=', $today->toIso8601String())->where('created_at', '<', $tomorrow)->count(),
                'Dalam produksi' => Order::where('status', 'processing')->count(),
                'Siap dikirim' => Order::where('status', 'ready')->where('fulfillment', 'delivery')->count(),
                'Sisa tagihan' => 'Rp'.number_format($balance, 0, ',', '.'),
            ],
            'orders' => Order::with('customer')->latest('id')->limit(8)->get(),
            'schedule' => $production->orderBy('scheduled_at')->get(),
            'pendingOrders' => Order::where('status', 'pending')->count(),
            'pendingPayments' => Payment::awaitingManualVerification()->count(),
            'cashflow' => $cashflow,
            'days' => $days,
        ];
    }
}
