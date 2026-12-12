<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Rincian biaya transaksi
            $table->decimal('subtotal_harga', 15, 2)
                ->default(0)
                ->after('harga_satuan');

            $table->decimal('service_fee', 15, 2)
                ->default(0)
                ->after('subtotal_harga');

            // Informasi jarak dan ongkos pengiriman
            $table->decimal('shipping_distance_km', 10, 2)
                ->nullable()
                ->after('service_fee');

            $table->decimal('shipping_rate_per_km', 15, 2)
                ->default(0)
                ->after('shipping_distance_km');

            $table->decimal('shipping_cost', 15, 2)
                ->default(0)
                ->after('shipping_rate_per_km');

            // Snapshot koordinat toko
            $table->decimal('store_latitude', 10, 7)->nullable();
            $table->decimal('store_longitude', 10, 7)->nullable();

            // Snapshot koordinat tujuan pembeli
            $table->decimal('buyer_latitude', 10, 7)->nullable();
            $table->decimal('buyer_longitude', 10, 7)->nullable();
        });

        // Pesanan lama tetap mempertahankan nilai total sebelumnya.
        DB::table('orders')->update([
            'subtotal_harga' => DB::raw('total_harga'),
        ]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'subtotal_harga',
                'service_fee',
                'shipping_distance_km',
                'shipping_rate_per_km',
                'shipping_cost',
                'store_latitude',
                'store_longitude',
                'buyer_latitude',
                'buyer_longitude',
            ]);
        });
    }
};