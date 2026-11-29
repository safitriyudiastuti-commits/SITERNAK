<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu pesanan (orders) = satu toko, dan boleh berisi beberapa barang (order_items).
        // Kolom ringkasan di orders (nama_item, jumlah, total_harga, dst.) tetap diisi agar halaman lama tidak rusak.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('livestock_id')->nullable()->constrained('livestock')->nullOnDelete();
            $table->foreignId('livestock_product_id')->nullable()->constrained('livestock_products')->nullOnDelete();

            // Salinan data barang saat dipesan (tetap benar walau barangnya diubah/dihapus peternak)
            $table->string('nama_item');
            $table->string('tipe_item', 20);            // individual | batch | produk
            $table->decimal('jumlah', 12, 2);
            $table->string('satuan', 50)->nullable();
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
