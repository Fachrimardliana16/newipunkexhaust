<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** PWA kini selalu aktif khusus panel admin; sakelar lama tidak dipakai lagi. */
    public function up(): void
    {
        DB::table('settings')->where('key', 'enable_pwa')->delete();
    }

    public function down(): void
    {
        // Sengaja tidak dikembalikan: fitur PWA panel admin tidak lagi memakai sakelar ini.
    }
};
