<?php

namespace App\Notifications;

use App\Models\Withdrawal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WithdrawalStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(public Withdrawal $withdrawal) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'judul' => 'Status penarikan diperbarui',
            'pesan' => 'Penarikan Rp'.number_format($this->withdrawal->jumlah, 0, ',', '.').' berstatus '.$this->withdrawal->status.'.',
            'withdrawal_id' => $this->withdrawal->id,
            'status' => $this->withdrawal->status,
            'catatan_admin' => $this->withdrawal->catatan_admin,
        ];
    }
}
