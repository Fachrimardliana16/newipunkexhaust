<?php

namespace App\Jobs;

use App\Mail\PesanKontakAdmin;
use App\Models\ContactMessage;
use App\Support\LogSurel;
use App\Support\Pengaturan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Memberi tahu admin bahwa ada pesan kontak baru.
 *
 * Dipisah dari penyimpanan pesan: kegagalan SMTP tidak boleh membuat
 * pengunjung melihat galat padahal pesannya sudah tersimpan. Pesan tetap
 * tersedia di panel meski email gagal.
 */
class KirimNotifikasiKontak implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120, 600];

    public function __construct(
        public readonly int $pesanKontakId,
    ) {}

    public function handle(): void
    {
        $pesan = ContactMessage::query()->find($this->pesanKontakId);

        if ($pesan === null) {
            return;
        }

        $tujuan = $this->tujuan();

        if ($tujuan === []) {
            Log::info('Notifikasi pesan kontak dilewati: alamat admin belum diisi', [
                'pesan_id' => $pesan->id,
            ]);

            return;
        }

        $mailable = new PesanKontakAdmin($pesan);
        $log = LogSurel::mulai(
            'kontak-admin:'.$pesan->id.':'.LogSurel::sidik(implode(',', $tujuan)),
            'kontak_admin',
            $tujuan,
            $mailable->envelope()->subject,
        );

        try {
            Mail::to($tujuan)->send($mailable);
            LogSurel::terkirim($log);

            Log::info('Notifikasi pesan kontak terkirim', [
                'pesan_id' => $pesan->id,
                'tujuan' => count($tujuan),
            ]);
        } catch (Throwable $e) {
            LogSurel::gagal($log, $e);

            Log::warning('Notifikasi pesan kontak gagal', [
                'pesan_id' => $pesan->id,
                'sebab' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Alamat admin, dari pengaturan yang sama dengan notifikasi pesanan.
     *
     * Kolom utama dan cadangan digabung, lalu hanya alamat sah yang dipakai —
     * satu alamat salah ketik tidak boleh menggagalkan seluruh pengiriman.
     *
     * @return array<int, string>
     */
    private function tujuan(): array
    {
        $toko = Pengaturan::instance();

        $kandidat = array_merge(
            explode(',', (string) $toko->teks('admin_email', '')),
            explode(',', (string) $toko->teks('contact_email', '')),
        );

        return collect($kandidat)
            ->map(fn (string $s) => trim($s))
            ->filter(fn (string $s) => filter_var($s, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();
    }

    public function failed(?Throwable $e): void
    {
        Log::error('Notifikasi pesan kontak gagal total', [
            'pesan_id' => $this->pesanKontakId,
            'sebab' => $e?->getMessage(),
        ]);
    }
}
