<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu keranjang per pengguna dan per sesi tamu.
 *
 * Sebelumnya hanya index biasa. Dua request paralel (klik ganda, atau dua tab
 * yang sama-sama membuat keranjang pertama) dapat membuat dua baris carts untuk
 * pemilik yang sama; item lalu tersebar di dua keranjang yang berbeda. UNIQUE
 * membuat basis data yang memutuskan, bukan urutan baca-lalu-tulis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            // Nilai NULL tidak dianggap duplikat oleh SQLite/MySQL/PostgreSQL,
            // jadi baris tamu dan baris akun tetap boleh berdampingan.
            $table->unique('user_id', 'idx_carts_user_unik');
            $table->unique('session_id', 'idx_carts_sesi_unik');
        });
    }

    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropUnique('idx_carts_user_unik');
            $table->dropUnique('idx_carts_sesi_unik');
        });
    }
};
