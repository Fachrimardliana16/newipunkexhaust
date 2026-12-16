<?php

namespace App\Console\Commands;

use App\Support\CatatanAktivitas;
use App\Support\PencadangProyek;
use Illuminate\Console\Command;
use Throwable;

/**
 * Backup penuh proyek: source code + media unggahan + dump basis data dalam
 * satu arsip .zip. Menyimpan beberapa salinan terakhir saja karena arsipnya
 * jauh lebih besar daripada cadangan basis data biasa.
 */
class CadangkanProyek extends Command
{
    protected $signature = 'iksan:backup-proyek
                            {--simpan=3 : Jumlah arsip proyek terakhir yang disimpan}
                            {--folder= : Folder tujuan (bawaan storage/app/backup)}';

    protected $description = 'Membuat arsip zip backup penuh proyek beserta basis data';

    public function handle(): int
    {
        $simpan = max(1, (int) $this->option('simpan'));
        $folder = (string) ($this->option('folder') ?: storage_path('app/backup'));

        try {
            $hasil = PencadangProyek::buat($folder);
            $ukuranMb = round($hasil['ukuran'] / 1024 / 1024, 2);

            $this->info(sprintf(
                'Backup proyek tersimpan: %s (%.2f MB, %d berkas)',
                $hasil['nama'],
                $ukuranMb,
                $hasil['berkas'],
            ));
        } catch (Throwable $e) {
            $this->error('Backup proyek gagal: '.$e->getMessage());
            CatatanAktivitas::catat('backup.gagal', ['sebab' => $e->getMessage(), 'jenis' => 'proyek']);

            return self::FAILURE;
        }

        // Sisakan beberapa arsip terbaru saja.
        $daftar = glob($folder.DIRECTORY_SEPARATOR.'iksan-proyek-*.zip') ?: [];

        if (count($daftar) > $simpan) {
            usort($daftar, fn (string $a, string $b) => filemtime($b) <=> filemtime($a));
            foreach (array_slice($daftar, $simpan) as $lama) {
                @unlink($lama);
            }
        }

        CatatanAktivitas::catat('backup.proyek', [
            'berkas' => $hasil['nama'],
            'ukuran_mb' => $ukuranMb,
        ]);

        return self::SUCCESS;
    }
}
