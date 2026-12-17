<?php

namespace App\Support;

use App\Models\EmailLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pencatat pengiriman email.
 *
 * Semua penulisan dibungkus try/catch: kegagalan mencatat log TIDAK boleh
 * menggagalkan pengiriman email atau pesanan. Bila tabel belum dimigrasi,
 * email tetap dikirim dan kegagalan pencatatan hanya masuk log aplikasi.
 */
class LogSurel
{
    private const SEBAB = [
        'batas_kirim' => [
            'label' => 'Daily sending limit reached',
            'saran' => 'The mail server rejected this message because the hosting account reached its daily sending limit. The email was not delivered. Wait for the quota to reset or resend it later, and consider a transactional email provider for reliable delivery.',
        ],
        'autentikasi' => [
            'label' => 'SMTP authentication failed',
            'saran' => 'The mail server rejected the username or password. Check the SMTP credentials in Site Settings → Email.',
        ],
        'koneksi' => [
            'label' => 'Mail server unreachable',
            'saran' => 'The application could not connect to the SMTP server. Check the host, port, and whether the hosting mail service is running.',
        ],
        'tls' => [
            'label' => 'Encrypted connection failed',
            'saran' => 'The TLS/SSL handshake with the mail server failed. Check the port and encryption setting in Site Settings → Email.',
        ],
        'penerima' => [
            'label' => 'Recipient rejected',
            'saran' => 'The mail server refused the recipient address or message content. Verify the customer email address and resend from the order page.',
        ],
        'lainnya' => [
            'label' => 'Email could not be sent',
            'saran' => 'An unexpected mail error occurred. Check the technical detail below and the application log, then resend after the problem is resolved.',
        ],
    ];

    /** Sidik alamat untuk kunci baris; tidak membocorkan email dalam bentuk hash polos. */
    public static function sidik(string $nilai): string
    {
        $kunci = (string) config('app.key');

        return $kunci !== ''
            ? hash_hmac('sha256', mb_strtolower(trim($nilai)), $kunci)
            : hash('sha256', mb_strtolower(trim($nilai)));
    }

    public static function mulai(
        string $kunci,
        string $jenis,
        string|array $penerima,
        ?string $subjek = null,
        ?string $kejadian = null,
        ?int $orderId = null,
    ): ?EmailLog {
        try {
            $tujuan = is_array($penerima)
                ? implode(', ', array_filter($penerima, fn ($e) => filled($e)))
                : $penerima;

            $log = EmailLog::query()->firstOrNew(['kunci' => mb_substr($kunci, 0, 191)]);

            $log->fill([
                'jenis' => $jenis,
                'kejadian' => $kejadian,
                'order_id' => $orderId,
                'penerima' => $tujuan,
                'subjek' => $subjek,
                'status' => EmailLog::STATUS_MENGIRIM,
                'sebab' => null,
                'galat' => null,
                'terkirim_pada' => null,
                'gagal_pada' => null,
            ]);

            $log->percobaan = ((int) ($log->percobaan ?? 0)) + 1;
            $log->save();

            return $log;
        } catch (Throwable $e) {
            Log::warning('Gagal mencatat log email', [
                'kunci' => $kunci,
                'sebab' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public static function terkirim(?EmailLog $log): void
    {
        if ($log === null) {
            return;
        }

        try {
            $log->forceFill([
                'status' => EmailLog::STATUS_TERKIRIM,
                'terkirim_pada' => now(),
                'gagal_pada' => null,
                'sebab' => null,
                'galat' => null,
            ])->save();
        } catch (Throwable $e) {
            Log::warning('Gagal memperbarui log email terkirim', ['sebab' => $e->getMessage()]);
        }
    }

    public static function gagal(?EmailLog $log, Throwable|string|null $galat): void
    {
        if ($log === null) {
            return;
        }

        $pesan = $galat instanceof Throwable ? $galat->getMessage() : (string) $galat;

        try {
            $log->forceFill([
                'status' => EmailLog::STATUS_GAGAL,
                'gagal_pada' => now(),
                'terkirim_pada' => null,
                'sebab' => self::klasifikasi($pesan),
                'galat' => Str::limit(trim($pesan), 4000, ''),
            ])->save();
        } catch (Throwable $e) {
            Log::warning('Gagal memperbarui log email gagal', ['sebab' => $e->getMessage()]);
        }
    }

    public static function klasifikasi(?string $galat): string
    {
        $pesan = Str::lower(trim((string) $galat));

        if ($pesan === '') {
            return 'lainnya';
        }

        return match (true) {
            Str::contains($pesan, [
                'daily sending limit',
                'sending limit reached',
                'rate limit',
                'too many messages',
                'quota exceeded',
                'limit reached',
                'at most 10',
            ]) => 'batas_kirim',
            Str::contains($pesan, [
                '535',
                'authentication failed',
                'auth failed',
                'invalid credentials',
                'username and password not accepted',
                'not accepted',
                'authentication required',
            ]) => 'autentikasi',
            Str::contains($pesan, [
                'connection could not be established',
                'connection refused',
                'could not connect',
                'timed out',
                'timeout',
                'network is unreachable',
                'getaddrinfo',
                'could not resolve',
                'unable to connect',
            ]) => 'koneksi',
            Str::contains($pesan, ['ssl', 'tls', 'certificate', 'handshake']) => 'tls',
            Str::contains($pesan, [
                '550',
                '551',
                '552',
                '553',
                '554',
                'mailbox',
                'recipient',
                'user unknown',
                'no such user',
                'address rejected',
            ]) => 'penerima',
            default => 'lainnya',
        };
    }

    /**
     * @return array{label: string, saran: string}
     */
    public static function rincianSebab(?string $sebab): array
    {
        return self::SEBAB[$sebab ?? 'lainnya'] ?? self::SEBAB['lainnya'];
    }
}
