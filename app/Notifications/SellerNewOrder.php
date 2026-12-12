<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SellerNewOrder extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'judul' => 'Pesanan baru',
            'pesan' => 'Pesanan #'.$this->order->nomor_order.' menunggu konfirmasi Anda.',
            'order_id' => $this->order->id,
            'nomor_order' => $this->order->nomor_order,
            'status' => $this->order->status,
        ];
    }
}
