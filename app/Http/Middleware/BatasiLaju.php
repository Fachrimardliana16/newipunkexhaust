<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batas laju di tingkat rute (PRD Bagian 11.1).
 *
 * Ditaruh di middleware, bukan di dalam komponen Livewire, karena yang
 * dihitung adalah permintaan HTTP — dan karena jawabannya memang harus 429,
 * bukan pesan galat di dalam halaman.
 *
 * Dua lapis kunci dipakai:
 *
 *   1. IP + sesi: kuota normal per pengunjung. Satu kantor di balik NAT tidak
 *      saling menghabiskan jatah, karena setiap peramban punya sesi sendiri.
 *   2. IP saja: pagar atas yang lebih longgar. Tanpa lapis ini, siapa pun
 *      dapat menghapus cookie sesi untuk mendapat kuota baru tanpa batas.
 *
 * Di produksi, RateLimiter sebaiknya memakai Redis. Penyimpan file hanya
 * berlaku per node: dua node load-balanced akan menghitung kuota terpisah.
 */
class BatasiLaju
{
    /**
     * @param  string  $kunci  nama batas pada config('iksan.rate_limits')
     * @param  string|null  $hanyaBila  nama parameter kueri; batas hanya berlaku bila parameter itu terisi
     */
    public function handle(Request $request, Closure $next, string $kunci, ?string $hanyaBila = null): Response
    {
        $batas = (array) config('iksan.rate_limits.'.$kunci, []);

        if (count($batas) < 2) {
            return $next($request);
        }

        // Sebagian batas hanya berlaku untuk permintaan tertentu pada rute yang
        // sama. Pencarian misalnya: halaman /produk dibuka berkali-kali oleh
        // pengunjung biasa yang membaca katalog, dan membatasi seluruhnya berarti
        // menghukum pembacaan, bukan pencarian. Yang dibatasi hanya permintaan
        // yang benar-benar membawa kata kunci.
        if ($hanyaBila !== null && ! $request->filled($hanyaBila)) {
            return $next($request);
        }

        [$percobaan, $menit] = [(int) $batas[0], (int) $batas[1]];

        if ($percobaan <= 0) {
            return $next($request);
        }

        $ip = hash('sha256', (string) $request->ip());
        $sesi = $request->hasSession()
            ? hash('sha256', (string) $request->session()->getId())
            : '';

        $kunciSesi = 'laju:'.$kunci.':'.$ip.($sesi !== '' ? ':'.$sesi : '');
        $kunciIp = 'laju-ip:'.$kunci.':'.$ip;
        $batasIp = max($percobaan, $percobaan * 4);

        $terlaluCepat = RateLimiter::tooManyAttempts($kunciSesi, $percobaan)
            || RateLimiter::tooManyAttempts($kunciIp, $batasIp);

        if ($terlaluCepat) {
            $tunggu = max(
                RateLimiter::availableIn($kunciSesi),
                RateLimiter::availableIn($kunciIp),
            );

            return response()->view('errors.429', [
                'retryAfter' => $tunggu,
                'menit' => max(1, (int) ceil($tunggu / 60)),
            ], 429, [
                'Retry-After' => (string) $tunggu,
                'Cache-Control' => 'no-store',
            ]);
        }

        RateLimiter::hit($kunciSesi, $menit * 60);
        RateLimiter::hit($kunciIp, $menit * 60);

        return $next($request);
    }
}
