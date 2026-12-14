<?php

namespace Tests\Feature\Seller;

use App\Enums\StoreStatus;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaldoTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_balance_is_seller_income_less_non_rejected_withdrawals(): void
    {
        [$seller, $store] = $this->sellerWithStore();

        $this->createOrder($store, 'ORD-BALANCE', 'selesai', 100000);

        $this->createWithdrawal($store, $seller, 20000, 'selesai');
        $this->createWithdrawal($store, $seller, 10000, 'diproses');
        $this->createWithdrawal($store, $seller, 5000, 'menunggu');
        $this->createWithdrawal($store, $seller, 7000, 'ditolak');

        $this->actingAs($seller)
            ->get(route('seller.saldo.index'))
            ->assertOk()
            ->assertSeeText('Rp65.000')
            ->assertSeeText('Rp20.000');
    }

    public function test_withdrawal_cannot_exceed_available_balance(): void
    {
        [$seller, $store] = $this->sellerWithStore();

        $this->createOrder($store, 'ORD-BALANCE-LIMIT', 'selesai', 100000);

        $this->actingAs($seller)
            ->from(route('seller.saldo.index'))
            ->post(
                route('seller.saldo.tarik'),
                $this->withdrawalData(100001)
            )
            ->assertRedirect(route('seller.saldo.index'))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('withdrawals', 0);
    }

    public function test_completed_cod_orders_do_not_increase_withdrawable_balance(): void
    {
        [$seller, $store] = $this->sellerWithStore();

        $this->createOrder(
            $store,
            'ORD-BALANCE-COD',
            'selesai',
            100000,
            'belum',
            'cod'
        );

        $this->actingAs($seller)
            ->get(route('seller.saldo.index'))
            ->assertOk()
            ->assertViewHas('availableBalance', 0)
            ->assertSeeText(
                'Pesanan COD tidak masuk saldo yang dapat ditarik karena dibayar langsung ke peternak.'
            );
    }

    public function test_completed_paid_transfer_orders_increase_withdrawable_balance_without_platform_fee_deduction(): void
    {
        [$seller, $store] = $this->sellerWithStore();

        $this->createOrder(
            $store,
            'ORD-BALANCE-TRANSFER-PAID',
            'selesai',
            100000,
            'sah',
            'transfer_bank'
        );

        $this->actingAs($seller)
            ->get(route('seller.saldo.index'))
            ->assertOk()
            ->assertViewHas('availableBalance', 100000);
    }

    public function test_completed_transfer_orders_without_confirmed_payment_do_not_increase_withdrawable_balance(): void
    {
        [$seller, $store] = $this->sellerWithStore();

        $this->createOrder(
            $store,
            'ORD-BALANCE-TRANSFER-UNPAID',
            'selesai',
            100000,
            'menunggu_verifikasi',
            'transfer_bank'
        );

        $this->actingAs($seller)
            ->get(route('seller.saldo.index'))
            ->assertOk()
            ->assertViewHas('availableBalance', 0);
    }

    public function test_withdrawal_cannot_exceed_withdrawable_income_when_cod_income_is_present(): void
    {
        [$seller, $store] = $this->sellerWithStore();

        $this->createOrder(
            $store,
            'ORD-BALANCE-COD-IGNORED',
            'selesai',
            1000000,
            'belum',
            'cod'
        );

        $this->createOrder(
            $store,
            'ORD-BALANCE-TRANSFER-ONLY',
            'selesai',
            100000,
            'sah',
            'transfer_bank'
        );

        $this->actingAs($seller)
            ->from(route('seller.saldo.index'))
            ->post(
                route('seller.saldo.tarik'),
                $this->withdrawalData(100001)
            )
            ->assertRedirect(route('seller.saldo.index'))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('withdrawals', 0);
    }

    public function test_withdrawal_below_minimum_is_rejected(): void
    {
        [$seller] = $this->sellerWithStore();

        $this->actingAs($seller)
            ->from(route('seller.saldo.index'))
            ->post(
                route('seller.saldo.tarik'),
                $this->withdrawalData(49999)
            )
            ->assertRedirect(route('seller.saldo.index'))
            ->assertSessionHasErrors('jumlah');
    }

    public function test_only_one_pending_withdrawal_is_allowed_per_store(): void
    {
        [$seller, $store] = $this->sellerWithStore();

        $this->createOrder(
            $store,
            'ORD-PENDING-WITHDRAWAL',
            'selesai',
            200000
        );

        $this->actingAs($seller)
            ->post(
                route('seller.saldo.tarik'),
                $this->withdrawalData(50000)
            )
            ->assertRedirect(route('seller.saldo.index'));

        $this->actingAs($seller)
            ->from(route('seller.saldo.index'))
            ->post(
                route('seller.saldo.tarik'),
                $this->withdrawalData(50000)
            )
            ->assertRedirect(route('seller.saldo.index'))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('withdrawals', 1);
    }

    public function test_buyer_cannot_open_seller_balance_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('seller.saldo.index'))
            ->assertRedirect(route('seller.toko.pengajuan'));
    }

    public function test_balance_history_does_not_show_another_store_withdrawal(): void
    {
        [$seller, $store] = $this->sellerWithStore();
        [$otherSeller, $otherStore] = $this->sellerWithStore();

        $own = $this->createWithdrawal($store, $seller, 50000, 'menunggu');
        $foreign = $this->createWithdrawal($otherStore, $otherSeller, 60000, 'menunggu');

        $this->actingAs($seller)
            ->get(route('seller.saldo.index'))
            ->assertOk()
            ->assertSeeText((string) $own->nomor_rekening)
            ->assertDontSeeText((string) $foreign->nomor_rekening);
    }

    private function withdrawalData(int $amount): array
    {
        return [
            'jumlah' => $amount,
            'metode' => 'bank',
            'nama_bank' => 'Bank Nusantara',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Peternak',
        ];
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
        int $amount,
        string $paymentStatus = 'sah',
        string $method = 'transfer_bank'
    ): Order {
        return Order::query()->create([
            'nomor_order' => $number,
            'buyer_id' => User::factory()->create()->id,
            'store_id' => $store->id,
            'livestock_id' => null,
            'livestock_product_id' => null,
            'nama_item' => 'Ternak',
            'tipe_item' => 'individual',
            'jumlah' => 1,
            'satuan' => 'ekor',
            'harga_satuan' => $amount,
            'total_harga' => $amount,
            'subtotal_harga' => $amount,
            'shipping_cost' => 0,
            'service_fee' => 2500,
            'metode_bayar' => $method,
            'status_bayar' => $paymentStatus,
            'status' => $status,
            'nama_penerima' => 'Penerima',
            'no_hp_penerima' => '08123456789',
            'alamat_penerima' => 'Alamat penerima',
            'kota_kabupaten_penerima' => 'Banyuwangi',
            'provinsi_penerima' => 'Jawa Timur',
        ]);
    }

    private function createWithdrawal(
        Store $store,
        User $seller,
        int $amount,
        string $status
    ): Withdrawal {
        return Withdrawal::query()->create([
            'store_id' => $store->id,
            'user_id' => $seller->id,
            'jumlah' => $amount,
            'metode' => 'bank',
            'nama_bank' => 'Bank Uji',
            'nomor_rekening' => (string) (1000000000 + $amount),
            'atas_nama' => 'Peternak',
            'status' => $status,
        ]);
    }
}