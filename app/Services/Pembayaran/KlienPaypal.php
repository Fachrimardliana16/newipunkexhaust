<?php

namespace App\Services\Pembayaran;

use App\Support\KomponenPengaturan;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Penyedok kredensial PayPal (checklist F4-05).
 *
 * Pengujian yang jujur harus memakai kredensial tersimpan, bukan yang baru
 * diketik, sehingga admin tahu pasangan yang benar-benar terpakai sudah sah.
 * Kredensial tidak pernah dikembalikan di dalam pesan hasil — PayPal sendiri
 * mengembalikan access_token untuk client id yang salah dan itu akan terbaca
 * di layar admin kalau isi balasan diteruskan mentah.
 */
class KlienPaypal
{
    public const SANDBOX = 'https://api-m.sandbox.paypal.com';

    public const LIVE = 'https://api-m.paypal.com';

    private const TIMEOUT = 15;

    public function dasar(): string
    {
        return KomponenPengaturan::mentah('paypal_mode') === 'live' ? self::LIVE : self::SANDBOX;
    }

    public function mode(): string
    {
        return KomponenPengaturan::mentah('paypal_mode') === 'live' ? 'live' : 'sandbox';
    }

    /**
     * Kredensial untuk lingkungan yang sedang aktif.
     *
     * Sandbox dan live disimpan terpisah supaya admin dapat menyiapkan keduanya
     * lalu berpindah mode lewat dropdown tanpa menimpa isian. Kunci lama
     * (`paypal_client_id` / `paypal_client_secret`) tetap dibaca sebagai
     * cadangan untuk basis data yang belum menjalankan migrasi pemindahan.
     *
     * @return array{0: string, 1: string}
     */
    public function kredensial(): array
    {
        $mode = $this->mode();
        $id = trim((string) (KomponenPengaturan::mentah("paypal_client_id_{$mode}") ?? ''));
        $rahasia = trim((string) (KomponenPengaturan::mentah("paypal_client_secret_{$mode}") ?? ''));

        if ($id === '' && $rahasia === '') {
            $id = trim((string) (KomponenPengaturan::mentah('paypal_client_id') ?? ''));
            $rahasia = trim((string) (KomponenPengaturan::mentah('paypal_client_secret') ?? ''));
        }

        return [$id, $rahasia];
    }

    /** Webhook ID untuk lingkungan yang sedang aktif. */
    public function idWebhook(): string
    {
        $mode = $this->mode();
        $id = trim((string) (KomponenPengaturan::mentah("paypal_webhook_id_{$mode}") ?? ''));

        if ($id === '') {
            $id = trim((string) (KomponenPengaturan::mentah('paypal_webhook_id') ?? ''));
        }

        return $id;
    }

    /** Kredensial aktif terisi dan bukan placeholder contoh bawaan. */
    public function kredensialSiap(): bool
    {
        [$id, $rahasia] = $this->kredensial();

        if ($id === '' || $rahasia === '') {
            return false;
        }

        $id = strtoupper($id);
        $rahasia = strtoupper($rahasia);

        return ! str_contains($id, 'CONTOH') && ! str_contains($rahasia, 'CONTOH');
    }

    /**
     * @return array{ok: bool, pesan: string, detail: array<string, mixed>}
     */
    public function ujiKoneksi(): array
    {
        [$id, $rahasia] = $this->kredensial();

        $kurang = [];

        if (blank($id)) {
            $kurang[] = 'Client ID';
        }

        if (blank($rahasia)) {
            $kurang[] = 'Client Secret';
        }

        if ($kurang !== []) {
            return [
                'ok' => false,
                'pesan' => 'Credentials incomplete: '.implode(' and ', $kurang).' not set.',
                'detail' => [],
            ];
        }

        $dasar = $this->dasar();

        try {
            $mulai = microtime(true);

            $respons = Http::asForm()
                ->withBasicAuth($id, $rahasia)
                ->timeout(self::TIMEOUT)
                ->post($dasar.'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

            $ms = (int) round((microtime(true) - $mulai) * 1000);

            if ($respons->status() === 401) {
                return [
                    'ok' => false,
                    'pesan' => 'PayPal rejected these credentials (401). Check the Client ID and Client Secret for '.$this->mode().' mode.',
                    'detail' => ['status' => 401, 'ms' => $ms, 'mode' => $this->mode()],
                ];
            }

            if (! $respons->successful()) {
                return [
                    'ok' => false,
                    'pesan' => 'PayPal responded with status '.$respons->status().'. Credentials could not be verified.',
                    'detail' => ['status' => $respons->status(), 'ms' => $ms, 'mode' => $this->mode()],
                ];
            }

            $token = (string) $respons->json('access_token');

            if ($token === '') {
                return [
                    'ok' => false,
                    'pesan' => 'PayPal responded 200 without an access_token. Credentials cannot be confirmed valid.',
                    'detail' => ['status' => 200, 'ms' => $ms, 'mode' => $this->mode()],
                ];
            }

            // Token tidak pernah diteruskan ke pemanggil. Yang dilaporkan hanya
            // keberadaannya dan sisa masa berlakunya.
            return [
                'ok' => true,
                'pesan' => 'Connection succeeded. '.$this->mode().' mode accepted the stored credentials.',
                'detail' => [
                    'status' => 200,
                    'ms' => $ms,
                    'mode' => $this->mode(),
                    'berlaku_detik' => (int) $respons->json('expires_in'),
                    'jenis_token' => (string) $respons->json('token_type'),
                ],
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'pesan' => 'Cannot reach PayPal: '.$this->pesanAman($e->getMessage()),
                'detail' => ['mode' => $this->mode()],
            ];
        }
    }

    /**
     * Pesan galat jaringan tidak boleh memuat kredensial. Laravel menyisipkan
     * URL lengkap pada sebagian galat, dan URL PayPal tidak memuat rahasia,
     * tetapi isi pesan tetap disaring untuk berjaga.
     */
    private function pesanAman(string $pesan): string
    {
        [$id, $rahasia] = $this->kredensial();

        foreach ([$id, $rahasia] as $rahasiaSatu) {
            if (filled($rahasiaSatu)) {
                $pesan = str_replace($rahasiaSatu, '[kredensial]', $pesan);
            }
        }

        return mb_substr($pesan, 0, 300);
    }
}
