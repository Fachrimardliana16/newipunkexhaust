<?php

namespace App\Services\Keamanan;

use App\Support\KomponenPengaturan;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Verifikasi Google reCAPTCHA v2 untuk form checkout.
 *
 * Aktif otomatis bila Site Key dan Secret Key diisi di Pengaturan → Advanced.
 * Bila kunci belum diisi, checkout tetap berjalan dengan jebakan bot bawaan
 * (honeypot, batas waktu, dan segel sesi).
 */
class KlienRecaptcha
{
    /** Ambang skor minimum untuk respons reCAPTCHA v3 (0.0–1.0). */
    private const SKOR_MIN = 0.5;

    public function siteKey(): string
    {
        return trim((string) Pengaturan::instance()->teks('recaptcha_site_key', ''));
    }

    public function secretKey(): string
    {
        return trim((string) (KomponenPengaturan::mentah('recaptcha_secret_key') ?? ''));
    }

    public function aktif(): bool
    {
        return $this->siteKey() !== '' && $this->secretKey() !== '';
    }

    /** Verifikasi token dari widget ke Google. Gagal tertutup bila Google tidak dapat dihubungi. */
    public function verifikasi(?string $token, ?string $ip = null): bool
    {
        if (! $this->aktif()) {
            return true;
        }

        $token = trim((string) $token);

        if ($token === '') {
            return false;
        }

        try {
            $respons = Http::asForm()
                ->timeout(8)
                ->post('https://www.google.com/recaptcha/api/siteverify', array_filter([
                    'secret' => $this->secretKey(),
                    'response' => $token,
                    'remoteip' => $ip,
                ]));

            if (! $respons->successful() || ! (bool) $respons->json('success')) {
                return false;
            }

            // Respons v2 tidak membawa score; respons v3 membawanya. Token v3
            // ber-skornya rendah (biasanya bot) tetap ditolak meskipun Google
            // menyatakan tokennya valid.
            $skor = $respons->json('score');

            if (is_numeric($skor) && (float) $skor < self::SKOR_MIN) {
                Log::warning('reCAPTCHA menolak skor rendah', ['skor' => (float) $skor]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Verifikasi reCAPTCHA gagal dihubungi', ['sebab' => $e->getMessage()]);

            return false;
        }
    }
}
