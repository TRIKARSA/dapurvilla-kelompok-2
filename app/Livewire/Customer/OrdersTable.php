<?php

namespace App\Livewire\Customer;

use App\Models\Order;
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
            $uuidAvailable = Order::supportsPublicIds();
            $query->where(function ($query) use ($term, $uuidAvailable) {
                $query->where('item', 'ilike', $term);
                if ($uuidAvailable) $query->orWhereRaw('CAST(public_id AS TEXT) ILIKE ?', [$term]);
            });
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
