<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(15);

        return view('seller.notifikasi.index', compact('notifications'));
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        $notification = $this->userNotifications($request)->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return $this->redirectToNotification($notification);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('seller.notifikasi.index')->with('success', 'Semua notifikasi sudah ditandai dibaca.');
    }

    private function userNotifications(Request $request): MorphMany
    {
        return $request->user()->notifications();
    }

    private function redirectToNotification(DatabaseNotification $notification): RedirectResponse
    {
        $data = $notification->data;

        if (! empty($data['withdrawal_id'])) {
            return redirect()->route('seller.saldo.index');
        }

        if (! empty($data['review_id'])) {
            return redirect()->route('seller.penilaian.index');
        }

        if (! empty($data['order_id'])) {
            return redirect()->route('seller.pesanan.show', $data['order_id']);
        }

        return redirect()->route('seller.notifikasi.index');
    }
}
