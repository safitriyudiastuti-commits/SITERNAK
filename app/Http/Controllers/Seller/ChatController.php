<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    /**
     * Mengambil toko milik peternak yang sedang login.
     */
    private function tokoSaya(): Store
    {
        return Store::where('user_id', Auth::id())->firstOrFail();
    }

    /**
     * Menampilkan daftar percakapan dengan pembeli.
     */
    public function index()
    {
        $toko = $this->tokoSaya();

        $percakapan = Conversation::with([
            'buyer',
            'latestMessage.sender',
        ])
            ->withCount([
                'messages as unread_count' => function ($query) {
                    $query->whereNull('read_at')
                        ->where('sender_id', '!=', Auth::id());
                },
            ])
            ->where('store_id', $toko->id)
            ->latest('updated_at')
            ->get();

        return view('seller.chat.index', compact('percakapan'));
    }

    /**
     * Mengambil pembaruan daftar percakapan secara otomatis.
     */
    public function updates()
    {
        $toko = $this->tokoSaya();

        $percakapan = Conversation::with([
            'buyer',
            'latestMessage',
        ])
            ->withCount([
                'messages as unread_count' => function ($query) {
                    $query->whereNull('read_at')
                        ->where('sender_id', '!=', Auth::id());
                },
            ])
            ->where('store_id', $toko->id)
            ->latest('updated_at')
            ->get();

        return response()->json([
            'conversations' => $percakapan->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->buyer->name ?? 'Pembeli',
                    'avatar' => mb_strtoupper(
                        mb_substr($item->buyer->name ?? 'P', 0, 1)
                    ),
                    'latest_message' => $item->latestMessage->message ?? 'Belum ada pesan.',
                    'sender_is_me' => $item->latestMessage
                        && (int) $item->latestMessage->sender_id === (int) Auth::id(),
                    'time' => $item->latestMessage
                        ? $item->latestMessage->created_at->format('d/m/Y H:i')
                        : '',
                    'unread_count' => $item->unread_count,
                    'url' => route('seller.chat.show', $item->id),
                ];
            }),
        ]);
    }

    /**
     * Menampilkan riwayat percakapan dengan pembeli.
     */
    public function show(Conversation $conversation)
    {
        $toko = $this->tokoSaya();

        abort_unless(
            (int) $conversation->store_id === (int) $toko->id,
            403,
            'Kamu tidak memiliki akses ke percakapan ini.'
        );

        // Tandai pesan dari pembeli sebagai sudah dibaca.
        $conversation->messages()
            ->where('sender_id', '!=', Auth::id())
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);

        $conversation->load('buyer');

        $pesan = $conversation->messages()
            ->with('sender')
            ->orderBy('created_at')
            ->get();

        return view('seller.chat.show', compact(
            'conversation',
            'pesan'
        ));
    }

    /**
     * Mengambil pesan terbaru secara otomatis.
     */
    public function messages(Request $request, Conversation $conversation)
    {
        $toko = $this->tokoSaya();

        abort_unless(
            (int) $conversation->store_id === (int) $toko->id,
            403,
            'Kamu tidak memiliki akses ke percakapan ini.'
        );

        // Tandai pesan dari pembeli sebagai sudah dibaca.
        $conversation->messages()
            ->where('sender_id', '!=', Auth::id())
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);

        $afterId = (int) $request->query('after_id', 0);

        $pesan = $conversation->messages()
            ->with('sender')
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->get();

        return response()->json([
            'messages' => $pesan->map(function ($item) {
                return [
                    'id' => $item->id,
                    'sender_id' => $item->sender_id,
                    'sender_name' => $item->sender->name ?? 'Pengguna',
                    'message' => $item->message,
                    'time' => $item->created_at->format('H:i'),
                    'is_mine' => (int) $item->sender_id === (int) Auth::id(),
                    'is_read' => !is_null($item->read_at),
                ];
            }),

            'read_ids' => $conversation->messages()
                ->where('sender_id', Auth::id())
                ->whereNotNull('read_at')
                ->pluck('id'),
        ]);
    }

    /**
     * Mengirim balasan kepada pembeli.
     */
    public function send(Request $request, Conversation $conversation)
    {
        $toko = $this->tokoSaya();

        abort_unless(
            (int) $conversation->store_id === (int) $toko->id,
            403,
            'Kamu tidak memiliki akses ke percakapan ini.'
        );

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 2000 karakter.',
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => Auth::id(),
            'message' => $validated['message'],
        ]);

        $conversation->touch();

        return redirect()->route(
            'seller.chat.show',
            $conversation->id
        );
    }
}