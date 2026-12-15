<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Payment extends Model
{
    public $timestamps = false;
    protected $casts = ['verified_at'=>'datetime','created_at'=>'datetime'];
    protected $fillable = ['order_id','method','reference','amount','evidence_path'];

    public static function supportsGateway(): bool
    {
        $model = new static;

        return $model->getConnection()->getSchemaBuilder()->hasColumn($model->getTable(), 'gateway_status');
    }

    public function scopeAwaitingManualVerification(Builder $query): Builder
    {
        $query->whereNull('verified_at')->whereNull('rejection_reason');

        return static::supportsGateway() ? $query->whereNull('gateway_status') : $query;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
