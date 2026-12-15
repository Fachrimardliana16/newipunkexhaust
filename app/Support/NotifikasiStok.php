<?php

namespace App\Support;

use App\Jobs\KirimPushAdmin;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Memberi tahu admin lewat push ketika stok varian menipis atau habis.
 *
 * Dipanggil setelah stok tersedia berkurang (terutama saat pesanan baru
 * menahan stok), bukan saat halaman panel dibuka. Setiap varian hanya
 * diberitahukan sekali per 12 jam untuk kondisi yang sama supaya beberapa
 * pesanan beruntun tidak membanjiri ponsel admin.
 */
class NotifikasiStok
{
    /**
     * @param  array<int, int|string|null>  $idVarian
     */
    public static function periksa(array $idVarian): void
    {
        if (! SakelarNotifikasi::kirimAktif('push_perangkat')) {
            return;
        }

        $id = array_values(array_unique(array_filter(
            array_map('intval', $idVarian),
            fn (int $v): bool => $v > 0,
        )));

        if ($id === []) {
            return;
        }

        $ambang = (int) Pengaturan::instance()->angka('low_stock_threshold', 3);
        $varian = ProductVariant::query()
            ->with('product')
            ->whereIn('id', $id)
            ->where('is_active', true)
            ->get();

        $habis = [];
        $menipis = [];

        foreach ($varian as $v) {
            $sisa = $v->stokTersedia();

            if ($sisa <= 0) {
                if (! SakelarNotifikasi::butirAktif('stok-habis')) {
                    continue;
                }
                $jenis = 'habis';
                $pesan = self::nama($v);
            } elseif ($sisa <= $ambang) {
                if (! SakelarNotifikasi::butirAktif('stok-menipis')) {
                    continue;
                }
                $jenis = 'menipis';
                $pesan = self::nama($v).' ('.$sisa.' left)';
            } else {
                continue;
            }

            // Cache::add gagal bila kunci sudah ada: artinya kondisi ini sudah
            // pernah diberitahukan dalam 12 jam terakhir.
            if (! Cache::add("notifikasi-stok:{$jenis}:{$v->id}", 1, now()->addHours(12))) {
                continue;
            }

            if ($jenis === 'habis') {
                $habis[] = $pesan;
            } else {
                $menipis[] = $pesan;
            }
        }

        if ($habis !== []) {
            self::kirim(
                'Stok habis',
                self::ringkas($habis),
                route('admin.products.index', ['stok' => 'habis'], false),
            );
        }

        if ($menipis !== []) {
            self::kirim(
                'Stok menipis',
                self::ringkas($menipis),
                route('admin.products.index', ['stok' => 'menipis'], false),
            );
        }
    }

    private static function nama(ProductVariant $v): string
    {
        $produk = $v->product?->judul() ?? 'Product';
        $label = $v->nama();

        return $label !== '' && $label !== null ? $produk.' — '.$label : $produk;
    }

    /** @param array<int, string> $daftar */
    private static function ringkas(array $daftar): string
    {
        $tampil = array_slice($daftar, 0, 3);
        $lebih = count($daftar) - count($tampil);

        return implode(' · ', $tampil).($lebih > 0 ? ' +'.$lebih.' more' : '');
    }

    private static function kirim(string $judul, string $isi, string $url): void
    {
        try {
            KirimPushAdmin::dispatch($judul, $isi, $url);
        } catch (Throwable $e) {
            Log::warning('Gagal mengantrekan push stok menipis', [
                'sebab' => $e->getMessage(),
            ]);
        }
    }
}
