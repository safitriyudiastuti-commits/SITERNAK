<?php

namespace Tests\Feature\Seller;

use App\Enums\StoreStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_order_count_includes_only_the_sellers_store(): void
    {
        [$seller, $store] = $this->sellerWithStore();
        [, $otherStore] = $this->sellerWithStore();

        $this->createOrder($store, 'ORD-PENDING-OWN', 'menunggu_konfirmasi');
        $this->createOrder($otherStore, 'ORD-PENDING-OTHER-1', 'menunggu_konfirmasi');
        $this->createOrder($otherStore, 'ORD-PENDING-OTHER-2', 'menunggu_konfirmasi');

        $this->actingAs($seller)
            ->get(route('seller.dasbor'))
            ->assertOk()
            ->assertSeeText('1 pesanan')
            ->assertSeeText('Segera periksa pesanan baru');
    }

    public function test_dashboard_income_uses_completion_date_without_deducting_platform_fee(): void
    {
        [$seller, $store] = $this->sellerWithStore();

        $current = $this->createOrder(
            $store,
            'ORD-COMPLETED-CURRENT',
            'selesai',
            100000
        );

        $this->setCompletionDate($current, now());

        $updatedThisMonthButCompletedLastMonth = $this->createOrder(
            $store,
            'ORD-COMPLETED-LAST',
            'selesai',
            50000
        );

        $this->setCompletionDate(
            $updatedThisMonthButCompletedLastMonth,
            now()->subMonthNoOverflow()->startOfMonth()->addDays(4)
        );

        $this->actingAs($seller)
            ->get(route('seller.dasbor'))
            ->assertOk()
            ->assertSeeText(
                'Pendapatan '.now()->locale('id')->translatedFormat('F')
            )
            ->assertSeeText('Rp 100.000');
    }

    public function test_dashboard_chart_has_six_months_of_income(): void
    {
        [$seller] = $this->sellerWithStore();

        $this->actingAs($seller)
            ->get(route('seller.dasbor'))
            ->assertOk()
            ->assertViewHas(
                'chart',
                fn (array $chart): bool => count($chart) === 6
            );
    }

    public function test_recent_orders_never_show_another_stores_orders(): void
    {
        [$seller, $store] = $this->sellerWithStore();
        [, $otherStore] = $this->sellerWithStore();

        $ownOrder = $this->createOrder(
            $store,
            'ORD-RECENT-OWN',
            'menunggu_konfirmasi'
        );

        $foreignOrder = $this->createOrder(
            $otherStore,
            'ORD-RECENT-FOREIGN',
            'selesai'
        );

        OrderItem::query()->create([
            'order_id' => $ownOrder->id,
            'nama_item' => 'Sapi pilihan',
            'tipe_item' => 'individual',
            'jumlah' => 1,
            'satuan' => 'ekor',
            'harga_satuan' => 100000,
            'subtotal' => 100000,
        ]);

        OrderItem::query()->create([
            'order_id' => $ownOrder->id,
            'nama_item' => 'Pakan ternak',
            'tipe_item' => 'produk',
            'jumlah' => 2,
            'satuan' => 'kg',
            'harga_satuan' => 10000,
            'subtotal' => 20000,
        ]);

        $this->actingAs($seller)
            ->get(route('seller.dasbor'))
            ->assertOk()
            ->assertSeeText($ownOrder->nomor_order)
            ->assertSeeText('2 barang')
            ->assertDontSeeText($foreignOrder->nomor_order);
    }

    public function test_buyer_cannot_open_seller_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('seller.dasbor'))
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

    private function createOrder(
        Store $store,
        string $number,
        string $status,
        int $amount = 100000
    ): Order {
        return Order::query()->create([
            'nomor_order' => $number,
            'buyer_id' => User::factory()->create([
                'name' => 'Pembeli '.$number,
            ])->id,
            'store_id' => $store->id,
            'livestock_id' => null,
            'livestock_product_id' => null,
            'nama_item' => 'Item '.$number,
            'tipe_item' => 'individual',
            'jumlah' => 1,
            'satuan' => 'ekor',
            'harga_satuan' => $amount,
            'total_harga' => $amount,
            'subtotal_harga' => $amount,
            'shipping_cost' => 0,
            'service_fee' => 2500,
            'metode_bayar' => 'transfer_bank',
            'status_bayar' => 'sah',
            'status' => $status,
            'nama_penerima' => 'Penerima',
            'no_hp_penerima' => '08123456789',
            'alamat_penerima' => 'Alamat penerima',
            'kota_kabupaten_penerima' => 'Banyuwangi',
            'provinsi_penerima' => 'Jawa Timur',
        ]);
    }

    private function setCompletionDate(Order $order, mixed $date): void
    {
        DB::table('order_status_histories')->insert([
            'order_id' => $order->id,
            'actor_id' => null,
            'status' => 'selesai',
            'keterangan' => 'Pesanan selesai.',
            'created_at' => $date,
        ]);
    }
}