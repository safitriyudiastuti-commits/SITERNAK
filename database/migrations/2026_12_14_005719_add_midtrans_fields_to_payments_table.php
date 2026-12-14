<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Sumber pembayaran: manual atau Midtrans
            $table->string('payment_gateway', 20)
                ->default('manual')
                ->after('status');

            // Identitas transaksi Midtrans
            $table->string('midtrans_order_id')->nullable()->unique();
            $table->string('midtrans_transaction_id')->nullable()->index();

            // Informasi Snap
            $table->text('snap_token')->nullable();
            $table->text('snap_redirect_url')->nullable();

            // Informasi hasil pembayaran
            $table->string('gateway_status', 30)->nullable();
            $table->string('payment_type', 50)->nullable();
            $table->string('payment_bank', 50)->nullable();
            $table->string('va_number', 100)->nullable();

            // Waktu pembayaran
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['midtrans_order_id']);
            $table->dropIndex(['midtrans_transaction_id']);

            $table->dropColumn([
                'payment_gateway',
                'midtrans_order_id',
                'midtrans_transaction_id',
                'snap_token',
                'snap_redirect_url',
                'gateway_status',
                'payment_type',
                'payment_bank',
                'va_number',
                'paid_at',
                'expires_at',
            ]);
        });
    }
};