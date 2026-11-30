<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Sinyal "daftar customer terbaru berubah" untuk kartu Newest Customers.
 *
 * Dipancarkan saat customer resmi baru dibuat, status berubah (mis. lead
 * menjadi deal atau sebaliknya), dihapus, atau dipulihkan. Payload sengaja
 * hanya berisi id: setiap penerima merender ulang daftar di server dengan
 * batas aksesnya sendiri, jadi tidak ada data customer yang bocor lewat
 * channel.
 *
 * `ShouldBroadcastNow`: tanpa queue (cron queue bisa telat ~60 detik).
 * `ShouldDispatchAfterCommit`: data sudah final saat penerima refresh.
 * `ShouldRescue`: Reverb mati tidak boleh menggagalkan simpan customer.
 */
class DashboardCustomerChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable;

    public function __construct(public int $customerId) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('dashboard');
    }

    public function broadcastAs(): string
    {
        return 'customer.changed';
    }

    public function broadcastWith(): array
    {
        return ['customer_id' => $this->customerId];
    }
}
