<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Livestock;
use App\Models\LivestockProduct;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Store;
use App\Services\ShippingRouteService;
use App\Support\SumberKatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Pemesanan: SATU pesanan = SATU toko, dan boleh berisi BEBERAPA barang dari toko itu.
 *
 * Barang datang dari salah satu dari tiga sumber:
 *  - barang[]    = "tipe:id:jumlah" (formulir pemesanan banyak barang)
 *  - tipe + item = satu barang langsung ("Pesan Sekarang" di halaman detail)
 *  - keranjang[] = id baris keranjang yang dicentang
 */
class PemesananController extends Controller
{
    public function create(Request $request)
    {
        $permintaan = $this->bacaPermintaan($request);
        $baris = $this->susunBaris($permintaan);

        if ($baris->isEmpty()) {
            return redirect()->route('buyer.keranjang.index')
                ->with('error', 'Pilih minimal satu barang yang masih tersedia untuk dipesan.');
        }

        if ($galat = $this->periksaSatuToko($baris)) {
            return redirect()->route('buyer.keranjang.index')->with('error', $galat);
        }

        $toko = $baris->first()->r;
        $storeModel = Store::find($toko->penjual_id);
        $u = $request->user();
        $kotaPembeli = old('kota_kabupaten', $u->kota_kabupaten);

        return view('buyer.pemesanan.create', [
            'baris' => $baris,
            'toko' => $toko,
            'lokasiToko' => $storeModel,
            'u' => $u,
            'kotaPembeli' => $kotaPembeli,
            'codBisa' => self::kotaKey($kotaPembeli) === self::kotaKey($toko->kota),
            'total' => $baris->sum('subtotal'),
            'bisaUbahJumlah' => $baris->count() === 1 && $toko->tipe !== 'individual',
            'keranjangIds' => array_values(array_filter(array_map('intval', (array) $request->input('keranjang', [])))),
        ]);
    }

    /**
     * Menghitung ongkir berdasarkan jarak rute jalan menggunakan OSRM.
     */
    public function hitungOngkir(
        Request $request,
        ShippingRouteService $shippingRouteService
    ) {
        $data = $request->validate([
            'buyer_latitude' => ['required', 'numeric', 'between:-90,90'],
            'buyer_longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'buyer_latitude.required' => 'Tentukan titik lokasi pengiriman pada peta.',
            'buyer_longitude.required' => 'Tentukan titik lokasi pengiriman pada peta.',
        ]);

        $permintaan = $this->bacaPermintaan($request);
        $baris = $this->susunBaris($permintaan);

        if ($baris->isEmpty()) {
            return response()->json([
                'message' => 'Barang yang dipesan tidak tersedia.',
            ], 422);
        }

        if ($galat = $this->periksaSatuToko($baris)) {
            return response()->json([
                'message' => $galat,
            ], 422);
        }

        $toko = Store::find($baris->first()->r->penjual_id);

        if (! $toko || $toko->status !== StoreStatus::Active) {
            return response()->json([
                'message' => 'Toko peternak belum terverifikasi atau tidak tersedia.',
            ], 422);
        }

        if ($toko->latitude === null || $toko->longitude === null) {
            return response()->json([
                'message' => 'Lokasi toko belum ditentukan oleh peternak.',
            ], 422);
        }

        try {
            $hasil = $shippingRouteService->hitung(
                (float) $toko->latitude,
                (float) $toko->longitude,
                (float) $data['buyer_latitude'],
                (float) $data['buyer_longitude']
            );

            return response()->json($hasil);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function store(
        Request $request,
        ShippingRouteService $shippingRouteService
    ) {
        $data = $request->validate([
            'nama_penerima' => ['required', 'string', 'max:100'],
            'no_hp_penerima' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'alamat_penerima' => ['required', 'string', 'max:255'],
            'kota_kabupaten' => ['required', 'string', 'max:100'],
            'provinsi' => ['required', 'string', 'max:100'],
            'metode_bayar' => ['required', 'in:transfer_bank,qris,cod'],

            'buyer_latitude' => ['required', 'numeric', 'between:-90,90'],
            'buyer_longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'metode_bayar.required' => 'Pilih salah satu metode pembayaran.',
            'no_hp_penerima.regex' => 'Nomor HP/WhatsApp tidak valid.',
            'buyer_latitude.required' => 'Tentukan titik lokasi pengiriman pada peta.',
            'buyer_longitude.required' => 'Tentukan titik lokasi pengiriman pada peta.',
        ]);

        $permintaan = $this->bacaPermintaan($request);
        $baris = $this->susunBaris($permintaan);

        if ($baris->isEmpty()) {
            return back()->withInput()->with('error', 'Barang yang dipesan sudah tidak tersedia.');
        }

        if ($galat = $this->periksaSatuToko($baris)) {
            return back()->withInput()->with('error', $galat);
        }

        $toko = Store::find($baris->first()->r->penjual_id);

        if (! $toko || $toko->status !== StoreStatus::Active) {
            return back()->withInput()->with('error', 'Toko peternak belum terverifikasi atau tidak tersedia.');
        }

        if ($toko->latitude === null || $toko->longitude === null) {
            return back()->withInput()->with(
                'error',
                'Lokasi toko belum ditentukan oleh peternak. Pesanan belum dapat diproses.'
            );
        }

        if (
            $data['metode_bayar'] === 'cod' &&
            self::kotaKey($data['kota_kabupaten']) !== self::kotaKey($toko->city)
        ) {
            return back()->withInput()->withErrors([
                'metode_bayar' => 'COD hanya tersedia jika kota/kabupaten Anda sama dengan peternak.',
            ]);
        }

        /*
         * Hitung ulang ongkir di server.
         * Jangan menggunakan jarak atau biaya yang dikirim dari browser.
         * Perhitungan dilakukan sebelum transaksi dan pengurangan stok.
         */
        try {
            $hasilOngkir = $shippingRouteService->hitung(
                (float) $toko->latitude,
                (float) $toko->longitude,
                (float) $data['buyer_latitude'],
                (float) $data['buyer_longitude']
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with(
                'error',
                'Ongkir gagal dihitung: '.$e->getMessage()
            );
        }

        $nama = $baris->mapWithKeys(
            fn ($b) => [$b->r->tipe.':'.$b->r->id => $b->r->nama]
        )->all();

        $jumlahBarang = $baris->count();

        $idKeranjang = array_values(array_filter(
            array_map('intval', (array) $request->input('keranjang', []))
        ));

        $idPesanan = DB::transaction(function () use (
            $permintaan,
            $nama,
            $toko,
            $data,
            $request,
            $idKeranjang,
            $hasilOngkir
        ) {
            // Kunci baris selalu dalam urutan yang sama agar dua pembeli tidak saling menunggu (deadlock).
            usort($permintaan, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

            $item = [];
            $subtotalPesanan = 0;

            foreach ($permintaan as [$tipe, $id, $jumlah]) {
                $jumlah = $tipe === 'individual' ? 1 : max(1, (float) $jumlah);

                if ($tipe === 'produk') {
                    $barang = LivestockProduct::whereKey($id)->lockForUpdate()->first();

                    $layak = $barang
                        && (int) $barang->store_id === (int) $toko->id
                        && (float) $barang->stok >= $jumlah
                        && $barang->tanggal_kedaluwarsa !== null
                        && $barang->tanggal_kedaluwarsa->gte(today());

                    $harga = $barang?->harga;
                    $satuan = $barang?->satuan;
                } else {
                    $barang = Livestock::whereKey($id)
                        ->where('mode', $tipe)
                        ->lockForUpdate()
                        ->first();

                    $layak = $barang
                        && (int) $barang->store_id === (int) $toko->id
                        && $barang->status === 'aktif'
                        && (float) $barang->stok >= $jumlah;

                    $harga = $barang?->harga;
                    $satuan = $barang?->satuan_jual;
                }

                if (! $layak) {
                    throw ValidationException::withMessages([
                        'barang' => 'Stok “'.($nama[$tipe.':'.$id] ?? 'barang').'” tidak mencukupi atau barang sudah tidak tersedia.',
                    ]);
                }

                // Kurangi stok.
                if ($tipe === 'produk') {
                    $barang->stok = (float) $barang->stok - $jumlah;
                } else {
                    $barang->stok = (int) round((float) $barang->stok - $jumlah);

                    if ($tipe === 'individual') {
                        $barang->status = 'dalam_proses';
                    }
                }

                $barang->save();

                $subtotal = round((float) $harga * $jumlah);
                $subtotalPesanan += $subtotal;

                $item[] = [
                    'tipe' => $tipe,
                    'barang' => $barang,
                    'nama' => $nama[$tipe.':'.$id] ?? 'Barang',
                    'jumlah' => $jumlah,
                    'satuan' => $satuan,
                    'harga' => (float) $harga,
                    'subtotal' => $subtotal,
                ];
            }

            $pertama = $item[0];
            $banyak = count($item) > 1;
            $tipeSama = collect($item)->pluck('tipe')->unique()->count() === 1;

            // Rincian biaya transaksi.
            $biayaLayanan = (int) $hasilOngkir['service_fee'];
            $biayaOngkir = (int) $hasilOngkir['shipping_cost'];

            $totalAkhir = $subtotalPesanan + $biayaLayanan + $biayaOngkir;

            // Kolom ringkasan di orders tetap diisi supaya halaman lama tetap terbaca.
            $order = Order::create([
                'nomor_order' => 'TEMP-'.uniqid(),
                'buyer_id' => $request->user()->id,
                'store_id' => $toko->id,

                'livestock_id' => $pertama['tipe'] === 'produk'
                    ? null
                    : $pertama['barang']->id,

                'livestock_product_id' => $pertama['tipe'] === 'produk'
                    ? $pertama['barang']->id
                    : null,

                'nama_item' => $banyak
                    ? $pertama['nama'].' + '.(count($item) - 1).' barang lainnya'
                    : $pertama['nama'],

                'tipe_item' => $banyak
                    ? ($tipeSama ? $pertama['tipe'] : 'campuran')
                    : $pertama['tipe'],

                'jumlah' => $banyak ? 1 : $pertama['jumlah'],
                'satuan' => $banyak ? 'paket' : $pertama['satuan'],
                'harga_satuan' => $banyak ? $subtotalPesanan : $pertama['harga'],

                // Rincian biaya.
                'subtotal_harga' => $subtotalPesanan,
                'service_fee' => $biayaLayanan,
                'shipping_distance_km' => $hasilOngkir['distance_km'],
                'shipping_rate_per_km' => $hasilOngkir['rate_per_km'],
                'shipping_cost' => $biayaOngkir,
                'total_harga' => $totalAkhir,

                // Simpan snapshot koordinat saat pesanan dibuat.
                'store_latitude' => $toko->latitude,
                'store_longitude' => $toko->longitude,
                'buyer_latitude' => $data['buyer_latitude'],
                'buyer_longitude' => $data['buyer_longitude'],

                'metode_bayar' => $data['metode_bayar'],
                'status' => 'menunggu_konfirmasi',

                'nama_penerima' => $data['nama_penerima'],
                'no_hp_penerima' => $data['no_hp_penerima'],
                'alamat_penerima' => $data['alamat_penerima'],
                'kota_kabupaten_penerima' => $data['kota_kabupaten'],
                'provinsi_penerima' => $data['provinsi'],
            ]);

            $order->update([
                'nomor_order' => sprintf(
                    'ORD-%s-%04d',
                    now()->format('ymd'),
                    $order->id
                ),
            ]);

            foreach ($item as $i) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'livestock_id' => $i['tipe'] === 'produk'
                        ? null
                        : $i['barang']->id,

                    'livestock_product_id' => $i['tipe'] === 'produk'
                        ? $i['barang']->id
                        : null,

                    'nama_item' => $i['nama'],
                    'tipe_item' => $i['tipe'],
                    'jumlah' => $i['jumlah'],
                    'satuan' => $i['satuan'],
                    'harga_satuan' => $i['harga'],
                    'subtotal' => $i['subtotal'],
                ]);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'actor_id' => $request->user()->id,
                'status' => 'menunggu_konfirmasi',
                'keterangan' => 'Pesanan berhasil dibuat.',
                'created_at' => now(),
            ]);

            // Barang yang dipesan dikeluarkan dari keranjang.
            if ($idKeranjang) {
                DB::table('cart_items')
                    ->where('user_id', $request->user()->id)
                    ->whereIn('id', $idKeranjang)
                    ->delete();
            }

            return $order->id;
        });

        return redirect()
            ->route('buyer.pesanan.show', $idPesanan)
            ->with(
                'success',
                $jumlahBarang > 1
                    ? "Pesanan dibuat ({$jumlahBarang} barang). Menunggu konfirmasi peternak."
                    : 'Pesanan dibuat. Menunggu konfirmasi peternak.'
            );
    }

    /** Daftar [tipe, id, jumlah] dari barang[], atau tipe+item, atau keranjang[] (berurutan). */
    private function bacaPermintaan(Request $request): array
    {
        if ($request->filled('barang')) {
            return collect((array) $request->input('barang'))->map(function ($s) {
                if (! preg_match('/^(individual|batch|produk):(\d+):(\d+(?:\.\d+)?)$/', (string) $s, $m)) {
                    return null;
                }

                return [$m[1], (int) $m[2], (float) $m[3]];
            })->filter()->values()->all();
        }

        if ($request->filled('tipe') && $request->filled('item')) {
            return [[
                (string) $request->input('tipe'),
                (int) $request->input('item'),
                max(1, (float) $request->input('jumlah', 1)),
            ]];
        }

        if ($request->filled('keranjang')) {
            $ids = array_values(array_filter(
                array_map('intval', (array) $request->input('keranjang'))
            ));

            return DB::table('cart_items')
                ->where('user_id', $request->user()->id)
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->get()
                ->map(fn ($b) => [
                    $b->tipe,
                    (int) $b->item_id,
                    (float) $b->jumlah,
                ])
                ->all();
        }

        return [];
    }

    /** Ubah permintaan menjadi baris yang sudah dicocokkan dengan katalog (harga, stok, nama terbaru). */
    private function susunBaris(array $permintaan): Collection
    {
        $baris = collect();

        foreach ($permintaan as [$tipe, $id, $jumlah]) {
            if (! in_array($tipe, ['individual', 'batch', 'produk'], true)) {
                continue;
            }

            $r = SumberKatalog::cari($tipe, (int) $id);

            if (! $r) {
                continue;
            }

            $jumlah = $tipe === 'individual'
                ? 1
                : min(max(1, (float) $jumlah), (float) $r->stok);

            $baris->push((object) [
                'r' => $r,
                'jumlah' => $jumlah,
                'subtotal' => $r->harga * $jumlah,
            ]);
        }

        return $baris;
    }

    /** Aturan: satu pesanan hanya untuk satu toko, dan ternak individual dipesan sendiri-sendiri. */
    private function periksaSatuToko(Collection $baris): ?string
    {
        if ($baris->pluck('r.penjual_id')->unique()->count() > 1) {
            return 'Satu pesanan hanya untuk satu toko. Pesan barang dari tiap toko secara terpisah.';
        }

        if (
            $baris->count() > 1 &&
            $baris->contains(fn ($b) => $b->r->tipe === 'individual')
        ) {
            return 'Ternak individual (satu ekor) dipesan sendiri-sendiri lewat tombol Pesan Sekarang.';
        }

        return null;
    }

    private static function kotaKey(?string $nilai): string
    {
        $nilai = mb_strtolower(trim((string) $nilai));

        return trim(preg_replace('/^(kota|kabupaten|kab\.?)\s+/u', '', $nilai));
    }
}