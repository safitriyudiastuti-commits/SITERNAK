<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat kontes ternak. Diisi dan dipertanggungjawabkan oleh peternak: tidak ada verifikasi admin.
 * Kolom status selalu bernilai 'verified' artinya "langsung tampil ke pembeli".
 */
class LivestockContestHistory extends Model
{
    protected $fillable = [
        'livestock_id',
        'contest_name',
        'category',
        'rank',
        'contest_date',
        'organizer',
        'certificate_path',
        'certificate_original_name',
        'certificate_mime_type',
        'status',
        'rejection_reason',
    ];

    /**
     * Apa pun jalur penyimpanannya (tombol "Tambah riwayat" di halaman detail, atau kolom kontes di form
     * tambah/ubah ternak), riwayat yang diisi peternak langsung tampil ke pembeli tanpa menunggu admin.
     */
    protected static function booted(): void
    {
        static::saving(function (self $riwayat): void {
            $riwayat->status = 'verified';
            $riwayat->rejection_reason = null;
        });
    }

    protected function casts(): array
    {
        return [
            'contest_date' => 'date',
        ];
    }

    public function livestock(): BelongsTo
    {
        return $this->belongsTo(Livestock::class);
    }

    /** Riwayat yang tampil ke pembeli (semua riwayat yang diisi peternak). */
    public function scopePublicVerified(Builder $query): Builder
    {
        return $query->where('status', 'verified');
    }
}
