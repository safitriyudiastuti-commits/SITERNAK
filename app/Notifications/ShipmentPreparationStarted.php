<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ShipmentPreparationStarted extends Notification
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
            'judul' => 'Pesanan disiapkan untuk pengiriman',
            'pesan' => 'Peternak sedang menyiapkan pesanan #'.$this->order->nomor_order.' untuk dikirim.',
            'order_id' => $this->order->id,
            'nomor_order' => $this->order->nomor_order,
            'status' => 'diproses',
        ];
    }
}
