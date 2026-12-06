<?php
namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Store
{
    public const STATUSES = [
        'pending'=>['Menunggu konfirmasi','Pesanan masuk dan menunggu pemeriksaan admin.'],
        'confirmed'=>['Dikonfirmasi','Admin menyetujui pesanan dan menetapkan harga akhir.'],
        'processing'=>['Diproses','Dapur sedang menyiapkan pesanan.'],
        'ready'=>['Siap','Pesanan selesai disiapkan.'],
        'shipped'=>['Dikirim','Pesanan dalam perjalanan menuju alamat pengiriman.'],
        'delivered'=>['Tiba','Admin mencatat pesanan telah tiba di alamat tujuan.'],
        'received'=>['Diterima','Pelanggan telah mengonfirmasi penerimaan pesanan.'],
        'completed'=>['Selesai','Admin telah menutup pesanan.'],
        'cancelled'=>['Dibatalkan','Admin membatalkan pesanan.'],
    ];
    public const PAYMENTS = ['unpaid'=>'Belum dibayar','partially_paid'=>'Dibayar sebagian','paid'=>'Lunas','refunded'=>'Dana dikembalikan'];
    public const CUSTOMER_STATUSES = [
        'pending'=>'Menunggu Konfirmasi','confirmed'=>'Pesanan Dikonfirmasi','processing'=>'Pesanan Diproses',
        'ready'=>'Pesanan Siap Dikirim','shipped'=>'Pesanan Dikirimkan','delivered'=>'Pesanan Sudah Sampai',
        'received'=>'Pesanan Diterima Pemilik','completed'=>'Pesanan Selesai','cancelled'=>'Pesanan Dibatalkan',
    ];

    public function move(Order $order, User $actor, string $status, ?int $price = null): void
    {
        $this->execute('SELECT move_order(?,?,?,?)', [$order->id,$actor->id,$status,$price]);
    }

    public function confirm(Order $order, User $actor, int $price, int $deliveryFee = 0, int $discount = 0): void
    {
        $this->execute('SELECT confirm_order(?,?,?,?,?)', [$order->id,$actor->id,$price,$deliveryFee,$discount]);
    }

    public function verify(int $id, User $actor): void
    {
        $this->execute('SELECT verify_payment(?,?)', [$id,$actor->id]);
    }

    public function reject(int $id, User $actor, string $reason): void
    {
        $this->execute('SELECT reject_payment(?,?,?)', [$id, $actor->id, $reason]);
    }

    public function refund(Order $order, User $actor, string $reference): void
    {
        $this->execute('SELECT refund_order(?,?,?)', [$order->id,$actor->id,$reference]);
    }

    private function execute(string $sql, array $bindings): void
    {
        try {
            DB::select($sql, $bindings);
        } catch (QueryException $e) {
            $message = match ($e->getCode()) {
                'P0001' => explode("\n", preg_replace('/^.*ERROR:\s*/', '', $e->errorInfo[2]))[0],
                '23505' => 'Referensi transaksi sudah digunakan.',
                default => throw $e,
            };
            throw ValidationException::withMessages(['status'=>$message]);
        }
    }
}
