<?php

namespace Tests\Feature\Console;

use App\Enums\StoreStatus;
use App\Models\CommodityCategory;
use App\Models\CommodityType;
use App\Models\LivestockProduct;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Store;
use App\Models\User;
use App\Notifications\OrderAutomaticallyCancelled;
use App\Services\SellerBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class PesananOtomatisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-12 12:00:00'));
    }

    public function test_unresponsive_pending_order_is_cancelled_stock_restored_and_both_parties_notified(): void
    {
        [$seller, $store] = $this->sellerWithStore();
        $product = $this->product($store, 3);
        $order = $this->createOrder($store, 'menunggu_konfirmasi');
        $this->attachProduct($order, $product, 2);
        $this->ageOrder($order, now()->subHours(25));
        Notification::fake();

        $this->artisan('siternak:batalkan-pesanan-tidak-direspons')
            ->expectsOutput('1 pesanan dibatalkan karena tidak direspons.')
            ->assertExitCode(0);

        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->assertSame(5.0, (float) $product->fresh()->stok);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'actor_id' => null,
            'status' => 'dibatalkan',
            'keterangan' => 'Dibatalkan otomatis: peternak tidak merespons dalam 24 jam. Stok barang dikembalikan.',
        ]);
        Notification::assertSentTo($order->buyer, OrderAutomaticallyCancelled::class);
        Notification::assertSentTo($seller, OrderAutomaticallyCancelled::class);
    }

    public function test_pending_and_unpaid_orders_not_past_their_deadline_are_not_changed(): void
    {
        [$seller, $store] = $this->sellerWithStore();
        $pending = $this->createOrder($store, 'menunggu_konfirmasi');
        $this->ageOrder($pending, now()->subHours(23));
        $confirmed = $this->createOrder($store, 'dikonfirmasi', 'transfer_bank', 'belum');
        $this->addHistory($confirmed, 'dikonfirmasi', now()->subHours(23));

        $this->artisan('siternak:batalkan-pesanan-tidak-direspons')->assertExitCode(0);
        $this->artisan('siternak:batalkan-pesanan-belum-dibayar')->assertExitCode(0);

        $this->assertSame('menunggu_konfirmasi', $pending->fresh()->status);
        $this->assertSame('dikonfirmasi', $confirmed->fresh()->status);
    }

    public function test_unpaid_rule_cancels_only_overdue_unpaid_non_cod_orders(): void
    {
        [, $store] = $this->sellerWithStore();
        $eligible = $this->createOrder($store, 'dikonfirmasi', 'transfer_bank', 'belum');
        $this->addHistory($eligible, 'dikonfirmasi', now()->subHours(25));
        $cod = $this->createOrder($store, 'dikonfirmasi', 'cod', 'belum');
        $this->addHistory($cod, 'dikonfirmasi', now()->subHours(25));
        $verifying = $this->createOrder($store, 'dikonfirmasi', 'transfer_bank', 'menunggu_verifikasi');
        $this->addHistory($verifying, 'dikonfirmasi', now()->subHours(25));
        $paid = $this->createOrder($store, 'dikonfirmasi', 'transfer_bank', 'sah');
        $this->addHistory($paid, 'dikonfirmasi', now()->subHours(25));

        $this->artisan('siternak:batalkan-pesanan-belum-dibayar')
            ->expectsOutput('1 pesanan dibatalkan karena belum dibayar.')
            ->assertExitCode(0);

        $this->assertSame('dibatalkan', $eligible->fresh()->status);
        $this->assertSame('dikonfirmasi', $cod->fresh()->status);
        $this->assertSame('dikonfirmasi', $verifying->fresh()->status);
        $this->assertSame('dikonfirmasi', $paid->fresh()->status);
    }

    public function test_running_pending_cancellation_twice_does_not_restore_stock_twice(): void
    {
        [, $store] = $this->sellerWithStore();
        $product = $this->product($store, 4);
        $order = $this->createOrder($store, 'menunggu_konfirmasi');
        $this->attachProduct($order, $product, 3);
        $this->ageOrder($order, now()->subHours(25));

        $this->artisan('siternak:batalkan-pesanan-tidak-direspons')->assertExitCode(0);
        $this->artisan('siternak:batalkan-pesanan-tidak-direspons')->assertExitCode(0);

        $this->assertSame(7.0, (float) $product->fresh()->stok);
        $this->assertSame(1, OrderStatusHistory::query()->where('order_id', $order->id)->where('status', 'dibatalkan')->count());
    }

    public function test_one_failed_order_does_not_stop_other_candidates(): void
    {
        [, $store] = $this->sellerWithStore();
        $product = $this->product($store, 3);
        $failedOrder = $this->createOrder($store, 'menunggu_konfirmasi');
        $this->attachProduct($failedOrder, $product, 2);
        $this->ageOrder($failedOrder, now()->subHours(25));
        $successfulOrder = $this->createOrder($store, 'menunggu_konfirmasi');
        $this->attachProduct($successfulOrder, $product, 1);
        $this->ageOrder($successfulOrder, now()->subHours(25));
        OrderStatusHistory::creating(function (OrderStatusHistory $history) use ($failedOrder): void {
            if ($history->order_id === $failedOrder->id && $history->status === 'dibatalkan') {
                throw new RuntimeException('History creation failed.');
            }
        });

        $this->artisan('siternak:batalkan-pesanan-tidak-direspons')
            ->expectsOutput('1 pesanan dibatalkan karena tidak direspons.')
            ->assertExitCode(0);

        $this->assertSame('menunggu_konfirmasi', $failedOrder->fresh()->status);
        $this->assertSame('dibatalkan', $successfulOrder->fresh()->status);
        $this->assertSame(4.0, (float) $product->fresh()->stok);
    }

    public function test_shipped_order_is_completed_and_appears_in_earning_calculation(): void
    {
        [, $store] = $this->sellerWithStore();
        $order = $this->createOrder($store, 'dikirim');
        $this->addHistory($order, 'dikirim', now()->subDays(8));

        $this->artisan('siternak:selesaikan-pesanan-otomatis')
            ->expectsOutput('1 pesanan ditandai selesai otomatis.')
            ->assertExitCode(0);

        $this->assertSame('selesai', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->diterima_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'actor_id' => null,
            'status' => 'selesai',
            'keterangan' => 'Dikonfirmasi otomatis: pembeli tidak mengonfirmasi dalam 7 hari.',
        ]);
        $completed = app(SellerBalanceService::class)->completedOrders($store->id, now()->startOfMonth());
        $this->assertTrue($completed->contains('nomor_order', $order->nomor_order));
    }

    private function sellerWithStore(): array
    {
        $seller = User::factory()->create();
        $store = Store::create([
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

    private function createOrder(Store $store, string $status, string $paymentMethod = 'transfer_bank', string $paymentStatus = 'belum'): Order
    {
        return Order::query()->create([
            'nomor_order' => 'ORD-AUTO-'.uniqid(),
            'buyer_id' => User::factory()->create()->id,
            'store_id' => $store->id,
            'livestock_id' => null,
            'livestock_product_id' => null,
            'nama_item' => 'Item otomatis',
            'tipe_item' => 'produk',
            'jumlah' => 1,
            'satuan' => 'kg',
            'harga_satuan' => 100000,
            'total_harga' => 100000,
            'metode_bayar' => $paymentMethod,
            'status_bayar' => $paymentStatus,
            'status' => $status,
            'nama_penerima' => 'Penerima',
            'no_hp_penerima' => '08123456789',
            'alamat_penerima' => 'Alamat penerima',
            'kota_kabupaten_penerima' => 'Banyuwangi',
            'provinsi_penerima' => 'Jawa Timur',
        ]);
    }

    private function ageOrder(Order $order, Carbon $createdAt): void
    {
        DB::table('orders')->where('id', $order->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    private function addHistory(Order $order, string $status, Carbon $createdAt): void
    {
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'actor_id' => null,
            'status' => $status,
            'keterangan' => 'Status '.$status,
            'created_at' => $createdAt,
        ]);
    }

    private function product(Store $store, float $stock): LivestockProduct
    {
        $category = CommodityCategory::query()->create([
            'group' => 'hasil_ternak',
            'name' => 'Produk otomatis',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $type = CommodityType::query()->create([
            'category_id' => $category->id,
            'name' => 'Produk tes',
            'selling_modes' => ['produk'],
            'purposes' => [],
            'form_fields' => CommodityType::DEFAULT_FORM_FIELDS,
            'is_active' => true,
        ]);

        return LivestockProduct::query()->create([
            'store_id' => $store->id,
            'commodity_type_id' => $type->id,
            'stok' => $stock,
            'satuan' => 'kg',
            'harga' => 50000,
            'tanggal_produksi' => today()->subDay(),
            'tanggal_kedaluwarsa' => today()->addDays(10),
        ]);
    }

    private function attachProduct(Order $order, LivestockProduct $product, float $quantity): void
    {
        OrderItem::query()->create([
            'order_id' => $order->id,
            'livestock_product_id' => $product->id,
            'nama_item' => 'Produk tes',
            'tipe_item' => 'produk',
            'jumlah' => $quantity,
            'satuan' => 'kg',
            'harga_satuan' => 50000,
            'subtotal' => $quantity * 50000,
        ]);
    }
}
