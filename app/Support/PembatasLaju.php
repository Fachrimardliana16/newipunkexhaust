<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Pembatas laju untuk aksi Livewire.
 *
 * Middleware BatasiLaju hanya melihat permintaan HTTP halaman. Aksi Livewire
 * datang ke /livewire/update, jadi komponen yang perlu membatasi tindakan
 * sendiri harus memakai kunci yang sama-sama berlapis:
 *
 *   - IP + sesi: kuota normal, sehingga satu kantor di balik NAT tidak saling
 *     menghabiskan jatah.
 *   - IP saja: pagar atas yang lebih longgar, supaya menghapus cookie sesi
 *     tidak memberi kuota baru tanpa batas.
 *
 * Di produksi, penyimpan RateLimiter harus Redis. Cache file hanya berlaku
 * per node; dua node akan menghitung kuota secara terpisah.
 */
class PembatasLaju
{
    /**
     * @return array{utama: string, ip: string}
     */
    public static function kunci(string $nama): array
    {
        $ip = hash('sha256', (string) request()->ip());
        $sesi = request()->hasSession()
            ? hash('sha256', (string) request()->session()->getId())
            : '';

        return [
            'utama' => 'laju:'.$nama.':'.$ip.($sesi !== '' ? ':'.$sesi : ''),
            'ip' => 'laju-ip:'.$nama.':'.$ip,
        ];
    }

    /**
     * Berapa detik pengunjung harus menunggu, atau null bila masih boleh.
     */
    public static function terlaluCepat(string $nama, int $maks): ?int
    {
        if ($maks <= 0) {
            return null;
        }

        $kunci = self::kunci($nama);
        $maksIp = max($maks, $maks * 4);

        if (! RateLimiter::tooManyAttempts($kunci['utama'], $maks)
            && ! RateLimiter::tooManyAttempts($kunci['ip'], $maksIp)) {
            return null;
        }

        return max(
            RateLimiter::availableIn($kunci['utama']),
            RateLimiter::availableIn($kunci['ip']),
        );
    }

    /** Catat satu percobaan pada kedua lapis. */
    public static function hit(string $nama, int $menit): void
    {
        $kunci = self::kunci($nama);

        RateLimiter::hit($kunci['utama'], $menit * 60);
        RateLimiter::hit($kunci['ip'], $menit * 60);
    }
}
