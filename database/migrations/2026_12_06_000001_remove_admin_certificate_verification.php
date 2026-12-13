<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sertifikat kontes tidak lagi diverifikasi admin (menjadi tanggung jawab peternak):
        // 1) semua riwayat kontes yang sudah diisi peternak langsung tampil ke pembeli,
        if (Schema::hasTable('livestock_contest_histories')) {
            DB::table('livestock_contest_histories')
                ->where('status', '!=', 'verified')
                ->update(['status' => 'verified', 'rejection_reason' => null]);
        }

    }

    public function down(): void
    {
        // Sengaja kosong: fitur verifikasi admin sudah dihapus.
    }
};
