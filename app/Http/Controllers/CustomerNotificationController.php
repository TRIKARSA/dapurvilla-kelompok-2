<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class CustomerNotificationController
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->latest()->paginate(25);
        return view('customer.notifications.index', [
            'notifications' => $notifications,
            'orderReferences' => Order::notificationReferences($request->user(), $notifications->items()),
        ]);
    }

    public function read(Request $request, string $notification)
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();
        return back();
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return back()->with('message', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
