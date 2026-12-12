<?php

namespace Tests\Feature\Seller;

use App\Enums\StoreStatus;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_is_limited_to_the_active_seller_store(): void
    {
        [$seller, $store] = $this->sellerWithStore();
        [, $foreignStore] = $this->sellerWithStore();
        $this->createOrder($store, 'ORD-REPORT-OWN', 100000);
        $this->createOrder($foreignStore, 'ORD-REPORT-FOREIGN', 900000);

        $this->actingAs($seller)->get(route('seller.laporan.index', ['bulan' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSeeText('ORD-REPORT-OWN')
            ->assertDontSeeText('ORD-REPORT-FOREIGN');
    }

    public function test_buyer_cannot_open_financial_report(): void
    {
        $this->actingAs(User::factory()->create())->get(route('seller.laporan.index'))
            ->assertRedirect(route('seller.toko.pengajuan'));
    }

    public function test_excel_and_pdf_exports_return_successful_responses(): void
    {
        [$seller] = $this->sellerWithStore();
        $month = now()->format('Y-m');

        $this->actingAs($seller)->get(route('seller.laporan.excel', ['bulan' => $month]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->actingAs($seller)->get(route('seller.laporan.pdf', ['bulan' => $month]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    private function sellerWithStore(): array
    {
        $seller = User::factory()->create();
        $store = Store::create(['user_id' => $seller->id, 'name' => 'Toko '.$seller->id, 'business_categories' => ['ternak_besar'], 'city' => 'Banyuwangi', 'province' => 'Jawa Timur', 'address' => 'Alamat toko', 'status' => StoreStatus::Active]);

        return [$seller, $store];
    }

    private function createOrder(Store $store, string $number, int $amount): Order
    {
        return Order::query()->create([
            'nomor_order' => $number, 'buyer_id' => User::factory()->create()->id, 'store_id' => $store->id,
            'livestock_id' => null, 'livestock_product_id' => null, 'nama_item' => 'Ternak', 'tipe_item' => 'individual',
            'jumlah' => 1, 'satuan' => 'ekor', 'harga_satuan' => $amount, 'total_harga' => $amount,
            'metode_bayar' => 'transfer_bank', 'status_bayar' => 'sah', 'status' => 'selesai',
            'nama_penerima' => 'Penerima', 'no_hp_penerima' => '08123456789', 'alamat_penerima' => 'Alamat penerima',
            'kota_kabupaten_penerima' => 'Banyuwangi', 'provinsi_penerima' => 'Jawa Timur',
        ]);
    }
}
