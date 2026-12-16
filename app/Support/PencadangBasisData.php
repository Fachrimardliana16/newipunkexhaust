<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Penyalin basis data untuk SQLite maupun MySQL/MariaDB.
 *
 * SQLite disalin dengan VACUUM INTO agar konsisten saat sedang ditulis.
 * MySQL/MariaDB (produksi di cPanel) tidak punya berkas yang bisa disalin,
 * jadi dump dibuat lewat PDO murni: SHOW CREATE TABLE + INSERT, tanpa
 * bergantung pada biner mysqldump yang belum tentu tersedia di shared hosting.
 */
class PencadangBasisData
{
    public static function driver(): string
    {
        return (string) DB::getDriverName();
    }

    public static function mysql(): bool
    {
        return in_array(self::driver(), ['mysql', 'mariadb'], true);
    }

    public static function ekstensi(): string
    {
        return self::mysql() ? '.sql' : '.sqlite';
    }

    public static function namaBerkas(): string
    {
        return 'iksan-'.now()->format('Y-m-d_His').self::ekstensi();
    }

    /** Lokasi berkas basis data SQLite (null untuk MySQL). */
    public static function berkasSqlite(): ?string
    {
        return self::mysql()
            ? null
            : (string) config('database.connections.'.config('database.default').'.database');
    }

    /**
     * Menulis salinan basis data ke $tujuan.
     *
     * @return array{tabel: int, byte: int}
     */
    public static function cadangkan(string $tujuan): array
    {
        if (self::mysql()) {
            return self::dumpMysql($tujuan);
        }

        self::salinSqlite($tujuan);

        return ['tabel' => 0, 'byte' => (int) @filesize($tujuan)];
    }

    public static function sah(string $jalur): bool
    {
        $ukuran = (int) @filesize($jalur);

        if ($ukuran < 100) {
            return false;
        }

        if (str_ends_with(strtolower($jalur), '.sqlite')) {
            $kepala = (string) @file_get_contents($jalur, false, null, 0, 16);

            return str_starts_with($kepala, 'SQLite format 3');
        }

        $awal = (string) @file_get_contents($jalur, false, null, 0, 4096);

        return str_contains($awal, 'CREATE TABLE')
            || str_contains($awal, 'INSERT INTO')
            || str_contains($awal, '-- Ipunk');
    }

    public static function ukuranByte(): int
    {
        try {
            if (self::mysql()) {
                $baris = DB::selectOne(
                    'SELECT COALESCE(SUM(data_length + index_length), 0) AS ukuran FROM information_schema.TABLES WHERE table_schema = ?',
                    [DB::getDatabaseName()],
                );

                return (int) ($baris->ukuran ?? 0);
            }

            $jalur = self::berkasSqlite();

            return $jalur !== null && is_file($jalur) ? (int) filesize($jalur) : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    private static function salinSqlite(string $tujuan): void
    {
        $sumber = (string) self::berkasSqlite();

        if ($sumber === '' || ! is_file($sumber)) {
            throw new RuntimeException('Berkas basis data tidak ditemukan: '.$sumber);
        }

        if (file_exists($tujuan)) {
            if (filesize($tujuan) === 0) {
                @unlink($tujuan);
            } else {
                throw new RuntimeException('Berkas tujuan sudah ada: '.$tujuan);
            }
        }

        $pdo = new PDO('sqlite:'.$sumber, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 30,
        ]);

        try {
            $literal = str_replace("'", "''", $tujuan);
            $pdo->exec("VACUUM INTO '".$literal."'");
        } finally {
            $pdo = null;
        }

        // Memastikan hasil salinan benar-benar dapat dibuka dan utuh.
        $cek = new PDO('sqlite:'.$tujuan, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 30,
        ]);

        try {
            $hasil = (string) $cek->query('PRAGMA integrity_check')->fetchColumn();
        } finally {
            $cek = null;
        }

        if (strtolower(trim($hasil)) !== 'ok') {
            throw new RuntimeException('Cadangan gagal pemeriksaan integritas: '.mb_substr($hasil, 0, 200));
        }
    }

    /** @return array{tabel: int, byte: int} */
    private static function dumpMysql(string $tujuan): array
    {
        $pdo = DB::connection()->getPdo();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $tangan = fopen($tujuan, 'wb');

        if ($tangan === false) {
            throw new RuntimeException('Berkas tujuan tidak dapat dibuat: '.$tujuan);
        }

        $tulis = static function (string $teks) use ($tangan): void {
            fwrite($tangan, $teks);
        };

        try {
            $tulis("-- Ipunk Exhaust database backup\n");
            $tulis('-- Generated: '.now()->toDateTimeString()."\n");
            $tulis('-- Database: '.DB::getDatabaseName()."\n\n");
            $tulis("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

            $tabel = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
            $jumlah = 0;

            foreach ($tabel as $baris) {
                $nama = (string) $baris[0];
                $kutip = str_replace('`', '``', $nama);

                $buat = $pdo->query("SHOW CREATE TABLE `{$kutip}`")->fetch(PDO::FETCH_NUM);
                $ddl = (string) ($buat[1] ?? '');

                $tulis("-- Table: {$nama}\nDROP TABLE IF EXISTS `{$kutip}`;\n{$ddl};\n\n");

                $stmt = $pdo->query("SELECT * FROM `{$kutip}`");

                while (($rekam = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                    $kolom = implode(', ', array_map(
                        static fn (string $c): string => '`'.str_replace('`', '``', $c).'`',
                        array_keys($rekam),
                    ));

                    $nilai = [];
                    foreach ($rekam as $v) {
                        $nilai[] = $v === null ? 'NULL' : $pdo->quote((string) $v);
                    }

                    $tulis("INSERT INTO `{$kutip}` ({$kolom}) VALUES (".implode(', ', $nilai).");\n");
                }

                $tulis("\n");
                $jumlah++;
            }

            $tulis("SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($tangan);
        }

        return ['tabel' => $jumlah, 'byte' => (int) @filesize($tujuan)];
    }
}
