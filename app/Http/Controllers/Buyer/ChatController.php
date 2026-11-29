<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    /**
     * Menampilkan daftar percakapan milik pembeli.
     */
    public function index()
    {
        $percakapan = Conversation::with([
            'store',
            'latestMessage.sender',
        ])
            ->withCount([
                'messages as unread_count' => function ($query) {
                    $query->whereNull('read_at')
                        ->where('sender_id', '!=', Auth::id());
                },
            ])
            ->where('buyer_id', Auth::id())
            ->latest('updated_at')
            ->get();

        return view('buyer.chat.index', compact('percakapan'));
    }

    /**
     * Mengambil pembaruan daftar percakapan secara otomatis.
     */
    public function updates()
    {
        $percakapan = Conversation::with([
            'store',
            'latestMessage',
        ])
            ->withCount([
                'messages as unread_count' => function ($query) {
                    $query->whereNull('read_at')
                        ->where('sender_id', '!=', Auth::id());
                },
            ])
            ->where('buyer_id', Auth::id())
            ->latest('updated_at')
            ->get();

        return response()->json([
            'conversations' => $percakapan->map(function ($item) {
                return [
                    'id' => $item->id,

                    'name' => $item->store->name ?? 'Toko',

                    'avatar' => mb_strtoupper(
                        mb_substr($item->store->name ?? 'T', 0, 1)
                    ),

                    'latest_message' => $item->latestMessage->message
                        ?? 'Belum ada pesan.',

                    'sender_is_me' => $item->latestMessage
                        && (int) $item->latestMessage->sender_id === (int) Auth::id(),

                    'time' => $item->latestMessage
                        ? $item->latestMessage->created_at->format('d/m/Y H:i')
                        : '',

                    'unread_count' => $item->unread_count,

                    'url' => route('buyer.chat.show', $item->id),
                ];
            }),
        ]);
    }

    /**
     * Membuka atau membuat percakapan dengan toko.
     */
    public function open(Store $store)
    {
        $conversation = Conversation::firstOrCreate([
            'buyer_id' => Auth::id(),
            'store_id' => $store->id,
        ]);

        return redirect()->route(
            'buyer.chat.show',
            $conversation->id
        );
    }

    /**
     * Mengambil pesan terbaru secara otomatis.
     */
    public function messages(Request $request, Conversation $conversation)
    {
        abort_unless(
            (int) $conversation->buyer_id === (int) Auth::id(),
            403,
            'Kamu tidak memiliki akses ke percakapan ini.'
        );

        // Tandai pesan dari penjual sebagai sudah dibaca.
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

            // ID pesan milik pembeli yang sudah dibaca penjual.
            'read_ids' => $conversation->messages()
                ->where('sender_id', Auth::id())
                ->whereNotNull('read_at')
                ->pluck('id'),
        ]);
    }

    /**
     * Menampilkan riwayat percakapan.
     */
    public function show(Conversation $conversation)
    {
        abort_unless(
            (int) $conversation->buyer_id === (int) Auth::id(),
            403,
            'Kamu tidak memiliki akses ke percakapan ini.'
        );

        // Tandai pesan dari penjual sebagai sudah dibaca.
        $conversation->messages()
            ->where('sender_id', '!=', Auth::id())
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);

        $conversation->load('store');

        $pesan = $conversation->messages()
            ->with('sender')
            ->orderBy('created_at')
            ->get();

        return view('buyer.chat.show', compact(
            'conversation',
            'pesan'
        ));
    }

    /**
     * Mengirim pesan kepada penjual.
     */
    public function send(Request $request, Conversation $conversation)
    {
        abort_unless(
            (int) $conversation->buyer_id === (int) Auth::id(),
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
            'buyer.chat.show',
            $conversation->id
        );
    }
}