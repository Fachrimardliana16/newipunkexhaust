<?php

namespace App\Support;

/**
 * Penyaring alamat email sebelum dikirimi surat.
 *
 * Alamat domain khusus pengujian (.test, .invalid, example.com) tidak mungkin
 * menerima email dan setiap percobaan kirim dihitung sebagai kegagalan oleh
 * batas per jam Exim (5 kegagalan/jam per domain). Data pesanan demo memakai
 * alamat seperti itu; tanpa saringan, kuota habis dan email pembeli asli ikut
 * dibuang.
 */
class SurelAman
{
    /** @var array<int, string> */
    private const AKHIRAN_TERLARANG = ['.test', '.invalid', '.localhost', '.example'];

    /** @var array<int, string> */
    private const DOMAIN_TERLARANG = ['example.com', 'example.org', 'example.net', 'localhost'];

    public static function valid(?string $email): bool
    {
        $email = trim((string) $email);

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $posisi = strrpos($email, '@');

        if ($posisi === false) {
            return false;
        }

        $domain = strtolower(substr($email, $posisi + 1));

        if (in_array($domain, self::DOMAIN_TERLARANG, true)) {
            return false;
        }

        foreach (self::AKHIRAN_TERLARANG as $akhiran) {
            if (str_ends_with($domain, $akhiran)) {
                return false;
            }
        }

        return true;
    }
}
