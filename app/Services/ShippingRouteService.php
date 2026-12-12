<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ShippingRouteService
{
    /**
     * Menghitung jarak perjalanan berdasarkan rute jalan menggunakan OSRM.
     */
    public function hitung(
        float $storeLatitude,
        float $storeLongitude,
        float $buyerLatitude,
        float $buyerLongitude
    ): array {
        $url = rtrim(config('services.osrm.url'), '/');

        $endpoint = $url.'/route/v1/driving/'
            .$storeLongitude.','.$storeLatitude.';'
            .$buyerLongitude.','.$buyerLatitude;

        $response = Http::timeout(15)
            ->retry(2, 500)
            ->get($endpoint, [
                'overview' => 'false',
                'steps' => 'false',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Layanan peta sedang tidak dapat diakses.');
        }

        $hasil = $response->json();

        if (
            ($hasil['code'] ?? null) !== 'Ok'
            || empty($hasil['routes'][0]['distance'])
        ) {
            throw new RuntimeException('Rute perjalanan tidak ditemukan.');
        }

        $jarakKm = $hasil['routes'][0]['distance'] / 1000;

        $tarifPerKm = (int) config('services.shipping.rate_per_km');
        $biayaLayanan = (int) config('services.shipping.service_fee');

        return [
            'distance_km' => round($jarakKm, 2),
            'rate_per_km' => $tarifPerKm,
            'shipping_cost' => (int) round($jarakKm * $tarifPerKm),
            'service_fee' => $biayaLayanan,
        ];
    }
}