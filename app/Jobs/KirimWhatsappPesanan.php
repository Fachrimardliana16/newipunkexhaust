<?php

namespace App\Jobs;

use App\Enums\MetodePembayaran;
use App\Jobs\Concerns\MenghubungiPembeli;
use App\Models\Order;
use App\Services\Pembayaran\PembayaranManual;
use App\Support\KomponenPengaturan;
use App\Support\Pengaturan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Satu kanal notifikasi: WhatsApp pembeli lewat Fonnte.
 *
 * Terpisah dari surel agar kegagalan API WhatsApp tidak memicu pengiriman
 * ulang surel yang sudah berhasil.
 */
class KirimWhatsappPesanan implements ShouldQueue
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
        $token = (string) KomponenPengaturan::mentah('fonnte_token');

        if (blank($token)) {
            return;
        }

        $pesanan = Order::query()->with(['items', 'user'])->find($this->pesananId);

        if ($pesanan === null) {
            return;
        }

        $tujuan = $this->teleponPembeli($pesanan);

        if ($tujuan === null) {
            return;
        }

        try {
            $respons = Http::withHeaders(['Authorization' => $token])
                ->timeout(15)
                ->asForm()
                ->post('https://api.fonnte.com/send', [
                    'target' => $this->normalkanTelepon($tujuan),
                    'message' => $this->isiPesan($pesanan),
                    'countryCode' => '62',
                ]);

            if (! $respons->successful() || $respons->json('status') === false) {
                throw new \RuntimeException(
                    'WhatsApp ditolak penyedia (HTTP '.$respons->status().'): '
                    .mb_substr((string) $respons->body(), 0, 200)
                );
            }

            Log::info('Notifikasi pesanan terkirim lewat WhatsApp', [
                'pesanan' => $pesanan->order_number,
                'kejadian' => $this->kejadian,
            ]);
        } catch (Throwable $e) {
            Log::warning('Notifikasi WhatsApp gagal', [
                'pesanan' => $pesanan->order_number,
                'sebab' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Isi pesan disusun dari data pesanan, bukan dari masukan pengguna.
     *
     * WhatsApp dipangkas: pesan panjang di aplikasi obrolan jarang dibaca
     * sampai habis.
     */
    private function isiPesan(Order $pesanan): string
    {
        $toko = Pengaturan::instance();
        $namaToko = (string) $toko->teks('site_name', 'Ipunk Exhaust');
        $nama = $this->namaPembeli($pesanan);

        $awal = match ($this->kejadian) {
            KirimNotifikasiPesanan::KEJADIAN_DIBUAT => "Hello {$nama}, we have received your order.",
            KirimNotifikasiPesanan::KEJADIAN_DIBAYAR => "Hello {$nama}, we have received your payment and will process the order shortly.",
            KirimNotifikasiPesanan::KEJADIAN_DIKIRIM => "Hello {$nama}, your order has been shipped.",
            KirimNotifikasiPesanan::KEJADIAN_DIBATALKAN => "Hello {$nama}, your order has been cancelled.",
            KirimNotifikasiPesanan::KEJADIAN_ONGKIR => "Hello {$nama}, the shipping quote for your order is ready.",
            KirimNotifikasiPesanan::KEJADIAN_BUKTI_DITOLAK => "Hello {$nama}, we could not verify your payment proof.",
            default => "Hello {$nama}, there is an update on your order.",
        };

        $baris = [
            $awal,
            '',
            'Order number: '.$pesanan->order_number,
            'Status: '.$pesanan->status->label(),
            'Total: '.dolar($pesanan->grand_total),
        ];

        if (filled($this->catatan)) {
            $baris[] = '';
            $baris[] = (string) $this->catatan;
        }

        // Instruksi pembayaran hanya untuk pesanan yang belum dibayar, dan
        // hanya bila rekeningnya memang sudah diisi.
        if ($this->kejadian === KirimNotifikasiPesanan::KEJADIAN_DIBUAT
            && $pesanan->payment_method === MetodePembayaran::Manual) {
            $manual = app(PembayaranManual::class);

            if ($manual->rekeningLengkap()) {
                $r = $manual->rekeningTujuan();

                $baris[] = '';
                $baris[] = 'Transfer to:';
                $baris[] = $r['bank'].' '.$r['nomor'];
                $baris[] = 'a.n. '.$r['atas_nama'];
                $baris[] = 'After transferring, upload the receipt from your order page.';
            }
        }

        if ($this->kejadian === KirimNotifikasiPesanan::KEJADIAN_DIKIRIM) {
            $baris[] = '';
            $baris[] = 'Track order: '.route('front.track', ['kode' => $pesanan->order_number]);
        }

        $baris[] = '';
        $baris[] = $namaToko;

        return implode("\n", $baris);
    }

    public function failed(?Throwable $e): void
    {
        Log::error('Notifikasi WhatsApp gagal total', [
            'pesanan_id' => $this->pesananId,
            'kejadian' => $this->kejadian,
            'sebab' => $e?->getMessage(),
        ]);
    }
}
