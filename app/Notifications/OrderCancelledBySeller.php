<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderCancelledBySeller extends Notification
{
    use Queueable;

    public function __construct(public Order $order, public string $reason) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'judul' => 'Pesanan dibatalkan penjual',
            'pesan' => 'Penjual membatalkan pesanan #'.$this->order->nomor_order.'. Alasan: '.$this->reason,
            'order_id' => $this->order->id,
            'nomor_order' => $this->order->nomor_order,
            'status' => 'dibatalkan',
        ];
    }
}
