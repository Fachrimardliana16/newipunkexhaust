<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Enkripsi muatan pembayaran yang sudah ada.
 *
 * `payload_json` memuat detail transaksi PayPal dan catatan penolakan bukti —
 * termasuk nama, surel, dan jejak audit. Sebelumnya kolom ini tersimpan sebagai
 * JSON terbuka. Cast model diubah menjadi `encrypted:array`; migrasi ini
 * mengubah baris lama agar tidak gagal didekripsi saat dibaca.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->ubah(fn (string $mentah): string => Crypt::encryptString($mentah));
    }

    public function down(): void
    {
        DB::table('payments')
            ->whereNotNull('payload_json')
            ->orderBy('id')
            ->chunkById(100, function ($baris): void {
                foreach ($baris as $satu) {
                    $mentah = (string) $satu->payload_json;

                    if ($mentah === '') {
                        continue;
                    }

                    try {
                        $terbuka = Crypt::decryptString($mentah);
                    } catch (DecryptException) {
                        continue;
                    }

                    DB::table('payments')
                        ->where('id', $satu->id)
                        ->update(['payload_json' => $terbuka]);
                }
            });
    }

    /**
     * @param  callable(string): string  $ubah
     */
    private function ubah(callable $ubah): void
    {
        DB::table('payments')
            ->whereNotNull('payload_json')
            ->orderBy('id')
            ->chunkById(100, function ($baris) use ($ubah): void {
                foreach ($baris as $satu) {
                    $mentah = (string) $satu->payload_json;

                    if ($mentah === '') {
                        continue;
                    }

                    // Baris yang sudah terenkripsi dilewati, sehingga migrasi
                    // aman dijalankan ulang setelah gangguan di tengah jalan.
                    try {
                        Crypt::decryptString($mentah);

                        continue;
                    } catch (DecryptException) {
                        // Bukan ciphertext: lanjutkan enkripsi.
                    }

                    DB::table('payments')
                        ->where('id', $satu->id)
                        ->update(['payload_json' => $ubah($mentah)]);
                }
            });
    }
};
