<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SellerPaymentDecision extends Notification
{
    use Queueable;

    public function __construct(public Order $order, public bool $approved) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $status = $this->approved ? 'sah' : 'belum';

        return [
            'judul' => $this->approved ? 'Pembayaran disetujui' : 'Pembayaran ditolak',
            'pesan' => 'Pembayaran pesanan #'.$this->order->nomor_order.($this->approved ? ' telah disetujui.' : ' ditolak oleh admin.'),
            'order_id' => $this->order->id,
            'nomor_order' => $this->order->nomor_order,
            'status_bayar' => $status,
        ];
    }
}
