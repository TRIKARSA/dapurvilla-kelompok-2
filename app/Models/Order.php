<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;

class Order extends Model
{
    public $timestamps = false;
    protected $fillable = ['user_id','item','quantity','fulfillment','address','delivery_recipient_name','delivery_phone','delivery_instructions','delivery_maps_url','customer_notes','scheduled_at'];
    protected $casts = ['created_at'=>'datetime','scheduled_at'=>'datetime'];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->public_id ??= (string) Str::uuid();
        });
    }

    public static function supportsPublicIds(): bool
    {
        $model = new static;

        return $model->getConnection()->getSchemaBuilder()->hasColumn($model->getTable(), 'public_id');
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        if (($field ?? $this->getRouteKeyName()) === 'public_id' && (!Str::isUuid($value) || !static::supportsPublicIds())) {
            return $query->whereRaw('1 = 0');
        }

        return parent::resolveRouteBindingQuery($query, $value, $field);
    }

    public static function notificationReferences(User $user, iterable $notifications): Collection
    {
        $ids = collect($notifications)->pluck('data.order_id')->filter()->unique();

        if ($ids->isEmpty() || !static::supportsPublicIds()) return collect();

        return $user->orders()->whereIn('id', $ids)->pluck('public_id', 'id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function receiptAvailable(): bool
    {
        return ($this->fulfillment === 'pickup' && $this->status === 'ready')
            || ($this->fulfillment === 'delivery' && $this->status === 'delivered');
    }

    public function customerPriceLabel(?int $amount): string
    {
        if ($amount !== null) {
            return 'Rp '.number_format($amount, 0, ',', '.');
        }

        return $this->status === 'cancelled' ? 'Harga tidak ditetapkan' : 'Menunggu harga';
    }

    public function adminNext(): ?string
    {
        return match ($this->status) {
            'pending' => 'confirmed', 'confirmed' => 'processing', 'processing' => 'ready',
            'ready' => $this->fulfillment === 'delivery' ? 'shipped' : null,
            'shipped' => 'delivered', 'received' => 'completed', default => null,
        };
    }
}
