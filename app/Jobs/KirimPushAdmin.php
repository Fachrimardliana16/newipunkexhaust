<?php

namespace App\Jobs;

use App\Support\NotifikasiPush;
use App\Support\SakelarNotifikasi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Mengirim push ke perangkat admin yang berlangganan.
 *
 * Dipicu dari alur server (pesanan baru, pembayaran diterima, stok menipis),
 * jadi notifikasi tetap sampai ke ponsel walau panel sedang tidak dibuka.
 * Sebelumnya push hanya dikirim oleh komponen lonceng saat halaman panel
 * dirender — artinya tidak ada kabar sama sekali ketika admin tidak membuka
 * panel.
 */
class KirimPushAdmin implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60, 300];

    public function __construct(
        public readonly string $judul,
        public readonly string $isi,
        public readonly string $url = '',
    ) {}

    public function handle(): void
    {
        if (! SakelarNotifikasi::kirimAktif('push_perangkat')) {
            return;
        }

        NotifikasiPush::keSemuaAdmin($this->judul, $this->isi, $this->url);
    }

    public function failed(Throwable $e): void
    {
        report($e);
    }
}
