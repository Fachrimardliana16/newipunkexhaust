<?php

namespace App\Console\Commands;

use App\Support\CatatanAktivitas;
use App\Support\PencadangBasisData;
use Illuminate\Console\Command;
use Throwable;

/**
 * Cadangan basis data (checklist F10-13).
 *
 * Mendukung SQLite (VACUUM INTO) maupun MySQL/MariaDB (dump SQL lewat PDO),
 * sehingga tombol "Backup now" bekerja di server cPanel yang memakai MySQL.
 * Menyimpan 14 salinan terakhir dan menolak berjalan bila ruang disk tersisa
 * kurang dari 500 MB.
 */
class CadangkanBasisData extends Command
{
    protected $signature = 'iksan:backup
                            {--simpan=14 : Jumlah salinan terakhir yang disimpan}
                            {--min-disk-mb=500 : Ruang disk minimum yang harus tersisa}
                            {--folder= : Folder tujuan (bawaan storage/app/backup)}
                            {--basis-data= : Berkas basis data SQLite yang disalin (bawaan dari koneksi aktif)}';

    protected $description = 'Menyimpan cadangan basis data dan membersihkan salinan lama';

    public function handle(): int
    {
        $minDiskMb = (int) $this->option('min-disk-mb');
        $simpan = max(1, (int) $this->option('simpan'));
        $folder = (string) ($this->option('folder') ?: storage_path('app/backup'));

        if (! is_dir($folder) && ! @mkdir($folder, 0775, true) && ! is_dir($folder)) {
            $this->error('Folder cadangan tidak dapat dibuat: '.$folder);

            return self::FAILURE;
        }

        $sisaMb = (int) floor(@disk_free_space($folder) / 1024 / 1024);

        if ($sisaMb > 0 && $sisaMb < $minDiskMb) {
            $this->error(sprintf(
                'Ruang disk tersisa %d MB, di bawah batas %d MB. Cadangan dibatalkan.',
                $sisaMb,
                $minDiskMb,
            ));

            CatatanAktivitas::catat('backup.gagal', [
                'sebab' => 'ruang disk kurang',
                'sisa_mb' => $sisaMb,
                'batas_mb' => $minDiskMb,
            ]);

            return self::FAILURE;
        }

        // SQLite: pastikan berkas ada & sehat sebelum menyalin.
        if (! PencadangBasisData::mysql()) {
            $basisData = (string) ($this->option('basis-data')
                ?: PencadangBasisData::berkasSqlite());

            if ($basisData === '' || ! is_file($basisData)) {
                $this->error('Berkas basis data tidak ditemukan: '.$basisData);

                return self::FAILURE;
            }

            $kepala = (string) @file_get_contents($basisData, false, null, 0, 16);

            if (filesize($basisData) < 1024 || ! str_starts_with($kepala, 'SQLite format 3')) {
                $this->error('Berkas basis data tampak rusak ('.filesize($basisData).' bita). Cadangan dibatalkan.');

                CatatanAktivitas::catat('backup.gagal', [
                    'sebab' => 'berkas basis data tidak sah',
                    'ukuran' => filesize($basisData),
                ]);

                return self::FAILURE;
            }
        }

        $nama = PencadangBasisData::namaBerkas();
        $tujuan = $folder.DIRECTORY_SEPARATOR.$nama;

        try {
            $hasil = PencadangBasisData::cadangkan($tujuan);

            if (! PencadangBasisData::sah($tujuan)) {
                throw new \RuntimeException('Hasil cadangan tidak tampak sah.');
            }

            $ukuranMb = round(filesize($tujuan) / 1024 / 1024, 2);

            $this->info(sprintf('Cadangan tersimpan: %s (%.2f MB)', $nama, $ukuranMb));
        } catch (Throwable $e) {
            @unlink($tujuan);

            $this->error('Cadangan gagal: '.$e->getMessage());

            CatatanAktivitas::catat('backup.gagal', ['sebab' => $e->getMessage()]);

            return self::FAILURE;
        }

        $terhapus = $this->bersihkanLama($folder, $simpan);

        if ($terhapus > 0) {
            $this->line($terhapus.' cadangan lama dihapus.');
        }

        $tersisa = count($this->daftarBerkas($folder));
        $this->info('Total cadangan tersimpan: '.$tersisa.' dari '.$simpan.' yang dijaga.');

        CatatanAktivitas::catat('backup.berhasil', [
            'berkas' => $nama,
            'ukuran_mb' => $ukuranMb,
            'tersisa' => $tersisa,
        ]);

        return self::SUCCESS;
    }

    /** @return array<int, string> */
    private function daftarBerkas(string $folder): array
    {
        return array_values(array_unique(array_merge(
            glob($folder.DIRECTORY_SEPARATOR.'iksan-*.sqlite') ?: [],
            glob($folder.DIRECTORY_SEPARATOR.'iksan-*.sql') ?: [],
        )));
    }

    private function bersihkanLama(string $folder, int $simpan): int
    {
        $daftar = $this->daftarBerkas($folder);

        if (count($daftar) <= $simpan) {
            return 0;
        }

        usort($daftar, fn (string $a, string $b) => filemtime($b) <=> filemtime($a));

        $terhapus = 0;

        foreach (array_slice($daftar, $simpan) as $lama) {
            if (@unlink($lama)) {
                $terhapus++;
            }
        }

        return $terhapus;
    }
}
