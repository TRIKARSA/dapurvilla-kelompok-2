<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    public $timestamps = false;
    protected $casts = ['snapshot'=>'array','issued_at'=>'datetime'];
    public const LABELS = ['invoice'=>'Faktur','payment_receipt'=>'Kuitansi pembayaran','paid_receipt'=>'Kuitansi lunas'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
