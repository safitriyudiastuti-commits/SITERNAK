<?php

namespace Tests\Feature\Seller;

use App\Enums\StoreStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_seller_sees_only_feedback_for_their_store(): void
    {
        [$seller, $store] = $this->sellerWithStore();
        [, $otherStore] = $this->sellerWithStore();
        $own = $this->createFeedback($store, 'ORD-OWN-FEEDBACK', 'Komentar toko sendiri');
        $foreign = $this->createFeedback($otherStore, 'ORD-OTHER-FEEDBACK', 'Komentar rahasia toko lain');

        $this->actingAs($seller)
            ->get(route('seller.feedback.index'))
            ->assertOk()
            ->assertSeeText($own->komentar)
            ->assertDontSeeText($foreign->komentar);
    }

    public function test_buyer_cannot_open_feedback_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('seller.feedback.index'))
            ->assertRedirect(route('seller.toko.pengajuan'));
    }

    private function sellerWithStore(): array
    {
        $seller = User::factory()->create();
        $store = Store::create([
            'user_id' => $seller->id,
            'name' => 'Toko '.$seller->id,
            'business_categories' => ['ternak_besar'],
            'city' => 'Banyuwangi',
            'province' => 'Jawa Timur',
            'address' => 'Alamat toko',
            'status' => StoreStatus::Active,
        ]);

        return [$seller, $store];
    }

    private function createFeedback(Store $store, string $number, string $comment): Review
    {
        $buyer = User::factory()->create();
        $order = Order::query()->create([
            'nomor_order' => $number,
            'buyer_id' => $buyer->id,
            'store_id' => $store->id,
            'livestock_id' => null,
            'livestock_product_id' => null,
            'nama_item' => 'Pakan ternak',
            'tipe_item' => 'produk',
            'jumlah' => 1,
            'satuan' => 'kg',
            'harga_satuan' => 10000,
            'total_harga' => 10000,
            'metode_bayar' => 'transfer_bank',
            'status' => 'selesai',
            'nama_penerima' => 'Penerima',
            'no_hp_penerima' => '08123456789',
            'alamat_penerima' => 'Alamat penerima',
            'kota_kabupaten_penerima' => 'Banyuwangi',
            'provinsi_penerima' => 'Jawa Timur',
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'nama_item' => 'Pakan ternak',
            'tipe_item' => 'produk',
            'jumlah' => 1,
            'satuan' => 'kg',
            'harga_satuan' => 10000,
            'subtotal' => 10000,
        ]);

        return Review::query()->create([
            'order_id' => $order->id,
            'store_id' => $store->id,
            'buyer_id' => $buyer->id,
            'rating' => 5,
            'komentar' => $comment,
        ]);
    }
}
