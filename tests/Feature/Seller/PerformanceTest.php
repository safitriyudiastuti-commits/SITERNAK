<?php

namespace Tests\Feature\Seller;

use App\Enums\StoreStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_seller_sees_performance_for_their_store_only(): void
    {
        [$seller, $store] = $this->sellerWithStore();
        [, $otherStore] = $this->sellerWithStore();
        $ownOrder = $this->createOrder($store, 'ORD-OWN-PERFORMANCE', 'selesai', 'Produk toko sendiri');
        $foreignOrder = $this->createOrder($otherStore, 'ORD-OTHER-PERFORMANCE', 'selesai', 'Produk toko lain');
        $this->createItem($ownOrder, 'Produk toko sendiri', 50000);
        $this->createItem($foreignOrder, 'Produk rahasia toko lain', 1000000);

        $this->actingAs($seller)
            ->get(route('seller.performa.index', ['periode' => 'semua']))
            ->assertOk()
            ->assertSeeText('Produk toko sendiri')
            ->assertDontSeeText('Produk rahasia toko lain');
    }

    public function test_buyer_cannot_open_performance_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('seller.performa.index'))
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

    private function createOrder(Store $store, string $number, string $status, string $name): Order
    {
        return Order::query()->create([
            'nomor_order' => $number,
            'buyer_id' => User::factory()->create()->id,
            'store_id' => $store->id,
            'livestock_id' => null,
            'livestock_product_id' => null,
            'nama_item' => $name,
            'tipe_item' => 'produk',
            'jumlah' => 1,
            'satuan' => 'kg',
            'harga_satuan' => 50000,
            'total_harga' => 50000,
            'metode_bayar' => 'transfer_bank',
            'status' => $status,
            'nama_penerima' => 'Penerima',
            'no_hp_penerima' => '08123456789',
            'alamat_penerima' => 'Alamat penerima',
            'kota_kabupaten_penerima' => 'Banyuwangi',
            'provinsi_penerima' => 'Jawa Timur',
        ]);
    }

    private function createItem(Order $order, string $name, int $subtotal): void
    {
        OrderItem::query()->create([
            'order_id' => $order->id,
            'nama_item' => $name,
            'tipe_item' => 'produk',
            'jumlah' => 1,
            'satuan' => 'kg',
            'harga_satuan' => $subtotal,
            'subtotal' => $subtotal,
        ]);
    }
}
