<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Status menunggu_aktivasi dihapus (registrasi mandiri). Pengguna di status itu sudah
 * membuktikan kepemilikan email lewat tautan atur kata sandi, jadi langsung aktif.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('activation_status', 'menunggu_aktivasi')
            ->update([
                'activation_status' => 'aktif',
                'activated_at' => DB::raw('COALESCE(activated_at, CURRENT_TIMESTAMP)'),
            ]);
    }

    public function down(): void
    {
        // Tidak dapat dibedakan lagi mana yang semula menunggu_aktivasi.
    }
};
