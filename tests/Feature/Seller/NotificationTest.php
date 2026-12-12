<?php

namespace Tests\Feature\Seller;

use App\Enums\StoreStatus;
use App\Models\CommodityCategory;
use App\Models\CommodityType;
use App\Models\LivestockProduct;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Notifications\SellerNewOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_only_sees_and_can_read_their_own_notifications(): void
    {
        [$seller, $store] = $this->sellerWithStore();
        [$otherSeller, $otherStore] = $this->sellerWithStore();
        $ownOrder = $this->createOrder($seller, $store, 'ORD-NOTIF-OWN');
        $otherOrder = $this->createOrder($otherSeller, $otherStore, 'ORD-NOTIF-OTHER');
        $seller->notify(new SellerNewOrder($ownOrder));
        $otherSeller->notify(new SellerNewOrder($otherOrder));
        $ownNotification = $seller->notifications()->firstOrFail();
        $otherNotification = $otherSeller->notifications()->firstOrFail();

        $this->actingAs($seller)->get(route('seller.notifikasi.index'))
            ->assertOk()
            ->assertSeeText($ownOrder->nomor_order)
            ->assertDontSeeText($otherOrder->nomor_order);

        $this->actingAs($seller)->post(route('seller.notifikasi.baca', $otherNotification->id))
            ->assertNotFound();
        $this->actingAs($seller)->post(route('seller.notifikasi.baca', $ownNotification->id))
            ->assertRedirect(route('seller.pesanan.show', $ownOrder));

        $this->assertNotNull($ownNotification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_seller_can_mark_all_their_notifications_as_read(): void
    {
        [$seller, $store] = $this->sellerWithStore();
        $order = $this->createOrder($seller, $store, 'ORD-NOTIF-READ-ALL');
        $seller->notify(new SellerNewOrder($order));
        $seller->notify(new SellerNewOrder($order));

        $this->actingAs($seller)->post(route('seller.notifikasi.baca-semua'))
            ->assertRedirect(route('seller.notifikasi.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, $seller->unreadNotifications()->count());
        $this->assertSame(2, $seller->readNotifications()->count());
    }

    public function test_buyer_is_redirected_from_seller_notifications(): void
    {
        $buyer = User::factory()->create();

        $this->actingAs($buyer)->get(route('seller.notifikasi.index'))
            ->assertRedirect(route('seller.toko.pengajuan'));
    }

    public function test_new_order_notifies_only_the_owner_of_its_store(): void
    {
        $buyer = User::factory()->create();
        [$seller, $store] = $this->sellerWithStore();
        [$otherSeller] = $this->sellerWithStore();
        $product = $this->product($store);

        $response = $this->actingAs($buyer)->post(route('buyer.pemesanan.store'), [
            'barang' => ['produk:'.$product->id.':1'],
            'nama_penerima' => 'Pembeli SITERNAK',
            'no_hp_penerima' => '08123456789',
            'alamat_penerima' => 'Alamat penerima',
            'kota_kabupaten' => 'Banyuwangi',
            'provinsi' => 'Jawa Timur',
            'metode_bayar' => 'transfer_bank',
        ]);

        $order = Order::query()->where('buyer_id', $buyer->id)->firstOrFail();
        $response->assertRedirect(route('buyer.pesanan.show', $order));
        $this->assertSame(1, $seller->notifications()->count());
        $this->assertSame(0, $otherSeller->notifications()->count());
        $this->assertSame(SellerNewOrder::class, $seller->notifications()->firstOrFail()->type);
        $this->assertSame($order->id, $seller->notifications()->firstOrFail()->data['order_id']);
    }

    private function sellerWithStore(): array
    {
        $seller = User::factory()->create();
        $store = Store::query()->create([
            'user_id' => $seller->id,
            'name' => 'Toko '.$seller->id,
            'business_categories' => ['hasil_ternak'],
            'city' => 'Banyuwangi',
            'province' => 'Jawa Timur',
            'address' => 'Alamat toko',
            'status' => StoreStatus::Active,
        ]);

        return [$seller, $store];
    }

    private function createOrder(User $buyer, Store $store, string $number): Order
    {
        return Order::query()->create([
            'nomor_order' => $number,
            'buyer_id' => $buyer->id,
            'store_id' => $store->id,
            'livestock_id' => null,
            'livestock_product_id' => null,
            'nama_item' => 'Produk notifikasi',
            'tipe_item' => 'produk',
            'jumlah' => 1,
            'satuan' => 'kg',
            'harga_satuan' => 25000,
            'total_harga' => 25000,
            'metode_bayar' => 'transfer_bank',
            'status_bayar' => 'belum',
            'status' => 'menunggu_konfirmasi',
            'nama_penerima' => 'Penerima',
            'no_hp_penerima' => '08123456789',
            'alamat_penerima' => 'Alamat penerima',
            'kota_kabupaten_penerima' => 'Banyuwangi',
            'provinsi_penerima' => 'Jawa Timur',
        ]);
    }

    private function product(Store $store): LivestockProduct
    {
        $category = CommodityCategory::query()->create([
            'group' => 'hasil_ternak', 'name' => 'Hasil notifikasi '.$store->id, 'sort_order' => 1, 'is_active' => true,
        ]);
        $type = CommodityType::query()->create([
            'category_id' => $category->id, 'name' => 'Produk notifikasi', 'selling_modes' => ['produk'],
            'purposes' => [], 'form_fields' => CommodityType::DEFAULT_FORM_FIELDS, 'is_active' => true,
        ]);

        return LivestockProduct::query()->create([
            'store_id' => $store->id,
            'commodity_type_id' => $type->id,
            'stok' => 5,
            'satuan' => 'kg',
            'harga' => 25000,
            'tanggal_produksi' => today()->subDay(),
            'tanggal_kedaluwarsa' => today()->addDays(10),
        ]);
    }
}
