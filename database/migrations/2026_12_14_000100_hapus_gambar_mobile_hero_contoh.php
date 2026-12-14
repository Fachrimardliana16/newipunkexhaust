<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Hapus gambar mobile hero yang masih menunjuk foto contoh.
 *
 * Dua slide lama menyimpan `media_path_mobile` ke `hero/slide-*.webp` — berkas
 * contoh berlatar hitam bertulisan "FOTO CONTOH". Di desktop gambar asli yang
 * dipakai, tetapi <picture> memilih sumber mobile di layar kecil, sehingga
 * pengunjung ponsel melihat kotak hitam. Setelah kolomnya dikosongkan, <picture>
 * jatuh ke gambar utama sampai admin mengunggah crop mobile yang benar.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('hero_slides')
            ->where('media_path_mobile', 'like', 'hero/slide-%')
            ->update(['media_path_mobile' => null]);
    }

    public function down(): void
    {
        // Tidak dipulihkan: jalur lama hanya menunjuk gambar contoh.
    }
};
