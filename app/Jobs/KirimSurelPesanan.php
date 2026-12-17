<?php

namespace App\Jobs;

use App\Jobs\Concerns\MenghubungiPembeli;
use App\Mail\PesananPembeli;
use App\Models\Order;
use App\Support\LogSurel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Satu kanal notifikasi: surel pembeli.
 *
 * Dipisah dari WhatsApp supaya percobaan ulang hanya mengulang kanal yang
 * gagal. Sebelumnya kedua kanal berada dalam satu job: bila surel berhasil
 * tetapi WhatsApp gagal, seluruh job diulang dan pembeli menerima surel yang
 * sama berkali-kali.
 */
class KirimSurelPesanan implements ShouldQueue
{
    use MenghubungiPembeli, Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120, 600];

    public function __construct(
        public readonly int $pesananId,
        public readonly string $kejadian,
        public readonly ?string $catatan = null,
    ) {}

    public function handle(): void
    {
        $pesanan = Order::query()->with(['items', 'user'])->find($this->pesananId);

        if ($pesanan === null) {
            return;
        }

        $tujuan = $this->surelPembeli($pesanan);

        if ($tujuan === null) {
            return;
        }

        $mailable = new PesananPembeli($pesanan, $this->kejadian, $this->catatan);
        $log = LogSurel::mulai(
            'pesanan-pembeli:'.$pesanan->id.':'.$this->kejadian.':'.LogSurel::sidik($tujuan),
            'pesanan_pembeli',
            $tujuan,
            $mailable->envelope()->subject,
            $this->kejadian,
            $pesanan->id,
        );

        try {
            Mail::to($tujuan)->send($mailable);
            LogSurel::terkirim($log);

            Log::info('Notifikasi pesanan terkirim lewat surel', [
                'pesanan' => $pesanan->order_number,
                'kejadian' => $this->kejadian,
            ]);
        } catch (Throwable $e) {
            LogSurel::gagal($log, $e);

            Log::warning('Notifikasi surel gagal', [
                'pesanan' => $pesanan->order_number,
                'sebab' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function failed(?Throwable $e): void
    {
        Log::error('Notifikasi surel gagal total', [
            'pesanan_id' => $this->pesananId,
            'kejadian' => $this->kejadian,
            'sebab' => $e?->getMessage(),
        ]);
    }
}
