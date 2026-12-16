<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mempercayai proxy (cloudflared) yang berjalan di mesin ini.
 *
 * Kenapa ini middleware sendiri, bukan `$middleware->trustProxies()` di
 * bootstrap/app.php:
 *
 * 1. Closure `withMiddleware()` berjalan SEBELUM konfigurasi terpasang di
 *    kontainer. Memanggil config() di sana melempar
 *    "ReflectionException: Class config does not exist" dan seluruh situs mati
 *    dengan 500. Memanggil env() di sana juga tidak menolong: setelah
 *    `php artisan config:cache`, Laravel TIDAK memuat .env sama sekali,
 *    sehingga env() mengembalikan null untuk semua kunci.
 *
 * 2. `$middleware->trustProxies()` hanya MENYETEL nilai pada kelas
 *    TrustProxies; ia tidak memasang middleware itu ke stack. Tanpa
 *    pemasangan, header X-Forwarded-Proto diabaikan.
 *
 * Akibat bila keduanya keliru (pernah terjadi di proyek ini): permintaan dari
 * tunnel tiba sebagai HTTP polos, seluruh URL aset dirender `http://`, dan
 * peramban memblokirnya sebagai mixed content — halaman tampil TANPA CSS.
 */
class PercayaiProxy
{
    /**
     * Rentang IP edge Cloudflare resmi (https://www.cloudflare.com/ips/).
     *
     * Ditambahkan otomatis supaya demo yang berada di belakang Cloudflare
     * tetap membaca IP pengunjung asli dari CF-Connecting-IP tanpa perlu
     * mengisi daftar panjang di .env. Header itu hanya dipercaya bila
     * REMOTE_ADDR memang berasal dari salah satu rentang ini (atau proxy
     * eksplisit di IKK_TRUSTED_PROXIES); koneksi langsung dari luar tidak
     * pernah bisa memalsukan IP.
     */
    private const CLOUDFLARE_PROXIES = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ];

    public function handle(Request $request, Closure $next): mixed
    {
        $proxies = config('iksan.trusted_proxies');

        // Proxy berjalan di mesin yang sama (cloudflared → nginx → php-cgi),
        // jadi loopback selalu dipercaya. BUKAN '*': wildcard membuat Laravel
        // mempercayai X-Forwarded-For dari siapa pun sehingga alamat IP dapat
        // dipalsukan untuk melewati pembatas laju/blokir. Nilai '*' dibuang.
        $daftar = [];

        if (is_string($proxies) && trim($proxies) !== '') {
            $diminta = array_map('trim', explode(',', $proxies));
            $adaBintang = in_array('*', $diminta, true);
            $daftar = array_values(array_filter(
                $diminta,
                fn (string $satu): bool => $satu !== '' && $satu !== '*',
            ));

            if ($adaBintang) {
                Log::warning('IKK_TRUSTED_PROXIES berisi "*"; wildcard diabaikan.');
            }
        }

        if ($daftar === []) {
            $daftar = ['127.0.0.1', '::1'];
        }

        $daftar = array_values(array_unique(array_merge($daftar, self::CLOUDFLARE_PROXIES)));

        // Alamat klien ikut dipercaya HANYA dari proxy di daftar ini.
        // Tanpa ini, semua pengunjung di belakang proxy tampak sebagai satu
        // IP: pembatas laju berbagi satu kuota untuk seluruh toko, dan satu
        // blokir brute-force dapat menutup situs bagi banyak orang.
        Request::setTrustedProxies(
            $daftar,
            Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Cloudflare (dan cloudflared) mengirim IP klien di CF-Connecting-IP.
        // Dipakai bila permintaan benar-benar datang dari proxy terpercaya;
        // koneksi langsung yang mencoba menyisipkan header ini diabaikan.
        $cfIp = (string) $request->headers->get('CF-Connecting-IP', '');

        if ($request->isFromTrustedProxy() && filter_var($cfIp, FILTER_VALIDATE_IP) !== false) {
            $request->headers->set('X-Forwarded-For', $cfIp);
        }

        // ── SKEMA DIKUNCI SETELAH PROXY DIPERCAYA ──────────────────────────
        //
        // Ini perbaikan "Does not use HTTPS — insecure requests" dari
        // PageSpeed. Sebelumnya skema dibiarkan mengikuti permintaan, jadi
        // halaman yang datang lewat tunnel tetap dapat merender URL aset,
        // canonical, dan formulir sebagai http:// bila ada satu jalur kode
        // yang memakai APP_URL atau kehilangan header. Peramban lalu
        // memblokirnya sebagai campuran konten.
        //
        // Kuncinya: HANYA ketika permintaan memang sudah terbukti aman
        // ($request->isSecure()). Akses pengembangan lewat
        // http://127.0.0.1:8100 tetap http, jadi CSS tidak hilang seperti
        // percobaan forceScheme tanpa syarat yang pernah merusak situs ini.
        if ($request->isSecure()) {
            URL::forceScheme('https');
        }

        $respons = $next($request);

        // HSTS: perintahkan peramban memakai https untuk permintaan
        // berikutnya — termasuk aset yang URL-nya terlanjur ditulis http di
        // CSS atau basis data. Ini penetral racun campuran konten yang paling
        // andal, karena berlaku sebelum aset diminta.
        if ($request->isSecure() && $respons instanceof Response) {
            $respons->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        return $respons;
    }
}
