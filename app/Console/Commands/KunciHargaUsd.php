<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\CacheKatalog;
use App\Support\Kurs;
use Illuminate\Console\Command;
use Throwable;

/**
 * Menyalin harga rupiah ke kolom USD sekali, lalu mengunci harga jual.
 *
 * Sebelum ini setiap render mengonversi harga memakai kurs terbaru. Harga yang
 * dibaca pembeli bisa berubah setiap enam jam, dan angka yang ditagih PayPal
 * dapat berbeda dari angka di halaman produk. Perintah ini menjadikan kolom
 * base_price_usd dan price_adjustment_usd sumber harga jual.
 *
 * Default adalah uji (tidak menulis). Jalankan dengan --terapkan setelah
 * memeriksa hasilnya.
 */
class KunciHargaUsd extends Command
{
    protected $signature = 'iksan:kunci-harga-usd
                            {--terapkan : Simpan nilai USD ke basis data}
                            {--rate= : Kurs rupiah per 1 USD; default kurs tersimpan}';

    protected $description = 'Kunci harga produk dan varian dalam USD dari kurs saat ini';

    public function handle(): int
    {
        $rate = $this->rate();

        if ($rate === null) {
            $this->error('Kurs USD tidak tersedia. Periksa koneksi atau isi --rate secara manual.');

            return self::FAILURE;
        }

        $terapkan = (bool) $this->option('terapkan');
        $produkBerubah = 0;
        $varianBerubah = 0;
        $tanpaHarga = 0;

        $daftar = Product::query()->with('variants')->orderBy('id')->get();

        foreach ($daftar as $produk) {
            $baseUsd = $produk->base_price_usd;

            if (($baseUsd === null || (float) $baseUsd <= 0) && (float) $produk->base_price > 0) {
                $baseUsd = round((float) $produk->base_price / $rate, 2);
                $produkBerubah++;

                if ($terapkan) {
                    $produk->update(['base_price_usd' => $baseUsd]);
                }

                $this->line(sprintf(
                    '%s · base Rp %s -> $%s',
                    $produk->sku,
                    number_format((float) $produk->base_price, 0, ',', '.'),
                    number_format((float) $baseUsd, 2, '.', ','),
                ));
            }

            if ($baseUsd === null || (float) $baseUsd <= 0) {
                $tanpaHarga++;
            }

            foreach ($produk->variants as $varian) {
                if ($varian->price_adjustment_usd === null) {
                    $adjUsd = round((float) $varian->price_adjustment / $rate, 2);
                    $varianBerubah++;

                    if ($terapkan) {
                        $varian->update(['price_adjustment_usd' => $adjUsd]);
                    }
                }
            }
        }

        if ($terapkan && ($produkBerubah > 0 || $varianBerubah > 0)) {
            CacheKatalog::tandaiBerubah('harga USD dikunci');
        }

        $this->newLine();
        $this->info(sprintf(
            '%s: %d produk, %d varian%s.',
            $terapkan ? 'Disimpan' : 'Akan disimpan',
            $produkBerubah,
            $varianBerubah,
            $tanpaHarga > 0 ? ', '.$tanpaHarga.' produk tanpa harga' : '',
        ));

        if (! $terapkan) {
            $this->warn('Uji saja. Jalankan ulang dengan --terapkan untuk menyimpan.');
        }

        return self::SUCCESS;
    }

    private function rate(): ?float
    {
        $manual = $this->option('rate');

        if ($manual !== null && $manual !== '') {
            $rate = (float) $manual;

            return $rate > 0 ? $rate : null;
        }

        try {
            $data = Kurs::usd(dariJaringan: true);
        } catch (Throwable) {
            return null;
        }

        $rate = (float) ($data['kurs'] ?? 0);

        if ($rate <= 0) {
            return null;
        }

        $this->line('Kurs: 1 USD = Rp '.number_format($rate, 0, ',', '.').' ('.($data['sumber'] ?? '-').')');

        return $rate;
    }
}
