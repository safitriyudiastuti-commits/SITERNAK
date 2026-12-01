<?php

namespace App\Services;

use App\Models\Livestock;
use App\Models\LivestockProduct;
use App\Models\Order;

class OrderStockService
{
    /**
     * Restore stock for an order.
     *
     * This method must only be called inside a DB::transaction after the order
     * status has been rechecked while holding a lock.
     */
    public function restore(Order $order): void
    {
        $items = $order->items()->orderBy('id')->get();

        if ($items->isEmpty()) {
            $items = collect([$order]);
        }

        foreach ($items as $item) {
            if ($item->livestock_product_id) {
                $product = LivestockProduct::query()
                    ->whereKey($item->livestock_product_id)
                    ->lockForUpdate()
                    ->first();

                if ($product) {
                    $product->stok = (float) $product->stok + (float) $item->jumlah;
                    $product->save();
                }
            }

            if ($item->livestock_id) {
                $livestock = Livestock::query()
                    ->whereKey($item->livestock_id)
                    ->lockForUpdate()
                    ->first();

                if ($livestock) {
                    $livestock->stok = (int) round((float) $livestock->stok + (float) $item->jumlah);

                    if ($livestock->mode === 'individual') {
                        $livestock->status = 'aktif';
                    }

                    $livestock->save();
                }
            }
        }
    }
}
