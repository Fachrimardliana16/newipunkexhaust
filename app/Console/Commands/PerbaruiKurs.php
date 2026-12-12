<?php

namespace App\Console\Commands;

use App\Support\Kurs;
use Illuminate\Console\Command;

/**
 * Menyegarkan kurs USD→IDR di latar belakang.
 *
 * Render halaman tidak boleh menunggu API eksternal. Command ini yang menjadi
 * satu-satunya jalur pengambilan kurs, dijalankan oleh penjadwal, sehingga
 * cache selalu hangat sebelum pengunjung membutuhkannya.
 */
class PerbaruiKurs extends Command
{
    protected $signature = 'iksan:perbarui-kurs';

    protected $description = 'Ambil kurs USD ke IDR dan simpan di cache';

    public function handle(): int
    {
        $data = Kurs::perbarui();

        if ($data === null) {
            $this->warn('Kurs tidak dapat diperbarui. Nilai lama tetap dipakai.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Kurs diperbarui: 1 USD = Rp%s (%s).',
            number_format($data['kurs'], 0, ',', '.'),
            $data['sumber'],
        ));

        return self::SUCCESS;
    }
}
