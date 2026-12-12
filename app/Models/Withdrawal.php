<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    protected $fillable = [
        'store_id', 'user_id', 'jumlah', 'metode', 'nama_bank', 'nomor_rekening', 'atas_nama',
        'status', 'catatan_admin', 'diproses_oleh', 'diproses_at',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'diproses_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
