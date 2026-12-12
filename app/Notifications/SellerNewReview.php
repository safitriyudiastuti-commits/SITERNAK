<?php

namespace App\Notifications;

use App\Models\Review;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SellerNewReview extends Notification
{
    use Queueable;

    public function __construct(public Review $review) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'judul' => 'Ulasan baru',
            'pesan' => 'Pembeli memberi ulasan '.$this->review->rating.' bintang untuk pesanan #'.$this->review->order?->nomor_order.'.',
            'review_id' => $this->review->id,
            'order_id' => $this->review->order_id,
            'rating' => $this->review->rating,
        ];
    }
}
