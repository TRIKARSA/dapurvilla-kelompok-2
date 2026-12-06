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

        $week = $today->copy()->subDays(6);
        $payments = (clone $verified)->where('verified_at', '>=', $week->toIso8601String())->where('verified_at', '<', $tomorrow)
            ->select(['verified_at', 'amount'])->get()
            ->groupBy(fn (Payment $payment) => $payment->verified_at->timezone(config('app.timezone'))->toDateString());
        $sales = collect(range(0, 6))->map(function (int $offset) use ($week, $payments): array {
            $day = $week->copy()->addDays($offset)->locale('id');
            return [
                'label' => $day->translatedFormat('j M'),
                'amount' => $payments->get($day->toDateString(), collect())->sum('amount'),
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
            'pendingPayments' => Payment::whereNull('verified_at')->whereNull('rejection_reason')->count(),
            'sales' => $sales,
        ];
    }
}
