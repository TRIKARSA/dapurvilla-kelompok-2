<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public $timestamps = false;
    protected $casts = ['verified_at'=>'datetime','created_at'=>'datetime'];
    protected $fillable = ['order_id','method','reference','amount','evidence_path'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
