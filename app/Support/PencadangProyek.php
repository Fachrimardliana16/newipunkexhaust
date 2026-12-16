<?php

namespace App\Support;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Backup penuh proyek: seluruh berkas aplikasi + unggahan + dump basis data
 * dalam satu berkas .zip.
 *
 * vendor/ dan node_modules/ tidak disertakan karena dapat dipasang ulang
 * dengan `composer install` dan `npm install`; menyertakannya membuat arsip
 * ratusan megabita dan sering melewati batas waktu shared hosting.
 * Berkas .env/.env.* juga tidak disertakan karena memuat kredensial. Simpan
 * salinan .env terpisah, terenkripsi, dan di luar server.
 */
class PencadangProyek
{
    /** Folder (relatif terhadap akar proyek) yang tidak ikut diarsipkan. */
    private const LEWATI = [
        'vendor', 'node_modules', '.git', '.idea', '.vscode', '.scratch-view', '.tmp-migrate',
        'storage/app/backup', 'storage/framework', 'storage/logs', 'bootstrap/cache',
    ];

    public static function namaBerkas(): string
    {
        return 'iksan-proyek-'.now()->format('Y-m-d_His').'.zip';
    }

    /**
     * @return array{nama: string, ukuran: int, berkas: int}
     */
    public static function buat(string $folder): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip tidak tersedia di server ini.');
        }

        if (! is_dir($folder) && ! @mkdir($folder, 0775, true) && ! is_dir($folder)) {
            throw new RuntimeException('Folder cadangan tidak dapat dibuat: '.$folder);
        }

        $akar = rtrim(base_path(), DIRECTORY_SEPARATOR);
        $nama = self::namaBerkas();
        $tujuan = $folder.DIRECTORY_SEPARATOR.$nama;

        $zip = new ZipArchive;

        if ($zip->open($tujuan, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Arsip zip tidak dapat dibuat: '.$tujuan);
        }

        $berkas = 0;

        try {
            $direktori = new RecursiveDirectoryIterator($akar, FilesystemIterator::SKIP_DOTS);
            $saring = new RecursiveCallbackFilterIterator($direktori, static function (\SplFileInfo $item) use ($akar): bool {
                if ($item->isLink()) {
                    return false;
                }

                $relatif = str_replace('\\', '/', substr($item->getPathname(), strlen($akar) + 1));

                if ($item->isDir()) {
                    foreach (self::LEWATI as $lewati) {
                        if ($relatif === $lewati || str_starts_with($relatif, $lewati.'/')) {
                            return false;
                        }
                    }

                    return true;
                }

                if ($item->getFilename() === '.DS_Store') {
                    return false;
                }

                // Kredensial lingkungan tidak boleh ikut arsip proyek. ZIP
                // dipindahkan ke luar server/offsite untuk pemulihan; ENV
                // memuat APP_KEY, password DB, SMTP, dan kredensial PayPal.
                // Salin .env secara terpisah dan terenkripsi.
                if (dirname($relatif) === '.' && $item->getFilename() !== '.env.example'
                    && ($item->getFilename() === '.env' || str_starts_with($item->getFilename(), '.env.'))) {
                    return false;
                }

                // Salinan basis data SQLite lokal tidak perlu ikut: dump segar
                // sudah dimasukkan ke dalam arsip di bawah.
                if (str_starts_with($relatif, 'database/') && str_ends_with(strtolower($relatif), '.sqlite')) {
                    return false;
                }

                if (str_starts_with($relatif, 'database/') && str_ends_with(strtolower($relatif), '.sqlite-wal')) {
                    return false;
                }

                if (str_starts_with($relatif, 'database/') && str_ends_with(strtolower($relatif), '.sqlite-shm')) {
                    return false;
                }

                return true;
            });

            foreach (new RecursiveIteratorIterator($saring) as $item) {
                /** @var \SplFileInfo $item */
                $relatif = str_replace('\\', '/', substr($item->getPathname(), strlen($akar) + 1));

                if ($zip->addFile($item->getPathname(), $relatif)) {
                    $berkas++;
                }
            }

            // Dump basis data segar di dalam arsip.
            $sementara = tempnam(sys_get_temp_dir(), 'iksan-db-');

            if ($sementara !== false) {
                try {
                    PencadangBasisData::cadangkan($sementara);
                    $namaDump = 'database/cadangan-'.now()->format('Y-m-d_His').PencadangBasisData::ekstensi();
                    $zip->addFile($sementara, $namaDump);
                    $berkas++;
                } catch (Throwable $e) {
                    $zip->close();
                    @unlink($tujuan);

                    throw new RuntimeException('Dump basis data gagal: '.$e->getMessage());
                }
            }

            if (! $zip->close()) {
                throw new RuntimeException('Arsip zip gagal disimpan.');
            }
        } catch (Throwable $e) {
            @unlink($tujuan);

            if (! $e instanceof RuntimeException) {
                throw new RuntimeException($e->getMessage());
            }

            throw $e;
        } finally {
            if (isset($sementara) && is_string($sementara) && is_file($sementara)) {
                @unlink($sementara);
            }
        }

        return ['nama' => $nama, 'ukuran' => (int) @filesize($tujuan), 'berkas' => $berkas];
    }
}
