<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    public $timestamps = false;
    protected $fillable = ['user_id','item','quantity','fulfillment','address','delivery_recipient_name','delivery_phone','delivery_instructions','delivery_maps_url','customer_notes','scheduled_at'];
    protected $casts = ['created_at'=>'datetime','scheduled_at'=>'datetime'];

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

    public function adminNext(): ?string
    {
        return match ($this->status) {
            'pending' => 'confirmed', 'confirmed' => 'processing', 'processing' => 'ready',
            'ready' => $this->fulfillment === 'delivery' ? 'shipped' : null,
            'shipped' => 'delivered', 'received' => 'completed', default => null,
        };
    }
}
