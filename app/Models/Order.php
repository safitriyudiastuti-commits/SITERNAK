<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'nomor_order',
        'buyer_id',
        'store_id',
        'livestock_id',
        'livestock_product_id',

        // Informasi barang
        'nama_item',
        'tipe_item',
        'jumlah',
        'satuan',
        'harga_satuan',

        // Rincian biaya transaksi
        'subtotal_harga',
        'service_fee',
        'shipping_distance_km',
        'shipping_rate_per_km',
        'shipping_cost',
        'total_harga',

        // Snapshot koordinat
        'store_latitude',
        'store_longitude',
        'buyer_latitude',
        'buyer_longitude',

        // Pembayaran
        'metode_bayar',
        'status_bayar',
        'status',

        // Informasi penerima
        'nama_penerima',
        'no_hp_penerima',
        'alamat_penerima',
        'kota_kabupaten_penerima',
        'provinsi_penerima',

        // Informasi penyelesaian
        'diterima_at',
        'catatan',
        'alasan_penolakan',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
        'harga_satuan' => 'decimal:2',

        // Biaya transaksi
        'subtotal_harga' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'shipping_distance_km' => 'decimal:2',
        'shipping_rate_per_km' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total_harga' => 'decimal:2',

        // Koordinat
        'store_latitude' => 'decimal:7',
        'store_longitude' => 'decimal:7',
        'buyer_latitude' => 'decimal:7',
        'buyer_longitude' => 'decimal:7',

        'diterima_at' => 'datetime',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function livestock(): BelongsTo
    {
        return $this->belongsTo(Livestock::class);
    }

    public function livestockProduct(): BelongsTo
    {
        return $this->belongsTo(LivestockProduct::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'order_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)
            ->orderBy('created_at');
    }
}