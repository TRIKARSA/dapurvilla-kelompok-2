<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerDashboardController
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $activeQuery = $user->orders()->whereNotIn('status', ['completed', 'cancelled']);
        $active = (clone $activeQuery)->latest('id')->limit(4)->get();
        $verifiedPayments = DB::table('payments')->select('order_id')->selectRaw('SUM(amount) AS paid')->whereNotNull('verified_at')->groupBy('order_id');
        $billBalance = DB::table('orders')->leftJoinSub($verifiedPayments, 'verified_payments', fn ($join) => $join->on('orders.id','=','verified_payments.order_id'))
            ->where('orders.user_id',$user->id)->whereNotIn('orders.status',['cancelled'])->whereNotIn('orders.payment_status',['refunded'])
            ->whereNotNull('orders.total')->selectRaw('COALESCE(SUM(GREATEST(orders.total - COALESCE(verified_payments.paid,0),0)),0) AS balance')->value('balance');
        $upcoming = $user->orders()->whereNotIn('status',['completed','cancelled'])->whereNotNull('scheduled_at')->where('scheduled_at', '>=', now()->toIso8601String())->orderBy('scheduled_at')->first();
        $recentOrders = $user->orders()->latest('id')->limit(6)->get();
        $featuredOrder = $upcoming ?? $active->first();
        $tracking = $featuredOrder ? DB::table('order_history')->where('order_id', $featuredOrder->id)->orderBy('id')->get() : collect();

        return view('customer.dashboard', [
            'active' => $active,
            'activeCount' => (clone $activeQuery)->count(),
            'completedCount' => $user->orders()->where('status', 'completed')->count(),
            'billBalance' => $billBalance,
            'upcoming' => $upcoming,
            'featuredOrder' => $featuredOrder,
            'recentOrders' => $recentOrders,
            'primaryAddress' => $user->primaryAddress(),
            'tracking' => $tracking,
            'pendingOrder' => $request->session()->get('pending_order'),
        ]);
    }
}
