<?php

namespace App\Livewire\Customer;

use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class OrdersTable extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public string $segment = 'all';
    public string $dateFrom = '';
    public string $dateTo = '';

    public function mount(): void
    {
        abort_unless(auth()->check() && !auth()->user()->is_admin, 403);
        $this->search = mb_substr((string) request()->query('search', ''), 0, 120);
        $this->segment = (string) request()->query('segment', 'all');
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'status', 'segment', 'dateFrom', 'dateTo'], true)) $this->resetPage();
    }

    public function repeat(int $orderId)
    {
        $order = Order::findOrFail($orderId);
        Gate::authorize('view', $order);
        abort_if(!auth()->user()->hasCompleteCustomerProfile(), 403);
        $new = Order::create([
            'user_id' => auth()->id(), 'item' => $order->item, 'quantity' => $order->quantity,
            'fulfillment' => $order->fulfillment, 'address' => $order->address, 'customer_notes' => $order->customer_notes,
            'delivery_recipient_name' => $order->delivery_recipient_name, 'delivery_phone' => $order->delivery_phone,
            'delivery_instructions' => $order->delivery_instructions, 'delivery_maps_url' => $order->delivery_maps_url,
        ]);
        return redirect()->route('customer.orders.show', $new)->with('message', 'Pesanan ulang dibuat untuk konfirmasi harga terbaru.');
    }

    public function render()
    {
        abort_unless(auth()->check() && !auth()->user()->is_admin, 403);
        $this->validate([
            'search' => 'nullable|string|max:120',
            'status' => 'nullable|in:pending,confirmed,processing,ready,shipped,delivered,received,completed,cancelled',
            'segment' => 'required|in:all,active,upcoming,completed,cancelled',
            'dateFrom' => 'nullable|date', 'dateTo' => 'nullable|date|after_or_equal:dateFrom',
        ]);
        $query = auth()->user()->orders()->withSum(['payments as verified_paid' => fn ($q) => $q->whereNotNull('verified_at')], 'amount');
        if ($this->search !== '') {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $this->search).'%';
            $query->where(fn ($q) => $q->where('item', 'ilike', $term)->orWhereRaw('CAST(id AS TEXT) ILIKE ?', [$term]));
        }
        if ($this->status !== '') $query->where('status', $this->status);
        if ($this->dateFrom !== '') $query->whereDate('created_at', '>=', $this->dateFrom);
        if ($this->dateTo !== '') $query->whereDate('created_at', '<=', $this->dateTo);
        match ($this->segment) {
            'active' => $query->whereNotIn('status', ['completed', 'cancelled']),
            'upcoming' => $query->whereNotNull('scheduled_at')->where('scheduled_at', '>=', now()),
            'completed' => $query->where('status', 'completed'),
            'cancelled' => $query->where('status', 'cancelled'),
            default => null,
        };

        return view('livewire.customer.orders-table', ['orders' => $query->latest('id')->paginate(10)]);
    }
}
