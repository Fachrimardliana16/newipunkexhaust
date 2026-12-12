<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Kurs USD→IDR untuk menyalin harga lama ke kolom dolar.
 *
 * Harga jual TIDAK dihitung dari kurs saat halaman dirender: nilainya sudah
 * disalin ke `base_price_usd` / `price_adjustment_usd`. Kelas ini hanya
 * menyediakan kurs untuk proses penyalinan di CLI/panel dan sebagai cadangan
 * bila kolom USD lama belum terisi.
 *
 * Aturan yang dipegang:
 *
 *  - RENDER TIDAK PERNAH MENUNGGU API. `usd()` hanya membaca cache. Hanya
 *    command terjadwal `iksan:perbarui-kurs` yang boleh memanggil jaringan.
 *  - GAGAL DENGAN TENANG. Bila sumber tidak dapat dihubungi, nilai cache lama
 *    tetap dipakai sampai percobaan berikutnya.
 *  - Kurs disimpan 6 jam; penjadwal memperbaruinya pada interval yang sama.
 */
class Kurs
{
    private const KUNCI = 'kurs:usd-idr';

    /**
     * Kurs yang sudah tersimpan di cache.
     *
     * Tidak pernah menyentuh jaringan. Dipakai jalur render halaman: menunggu
     * dua API dengan timeout 4 detik di tengah request membuat halaman produk
     * bergantung pada kecepatan frankfurter.dev, dan cache dingin yang tiba
     * bersamaan dapat memicu beberapa permintaan keluar sekaligus.
     *
     * @return array{kurs: float, sumber: string, waktu: string}|null
     */
    public static function tersimpan(): ?array
    {
        $tersimpan = Cache::get(self::KUNCI);

        return is_array($tersimpan) && isset($tersimpan['kurs']) ? $tersimpan : null;
    }

    /**
     * Berapa rupiah untuk 1 USD.
     *
     * @param  bool  $dariJaringan  Izinkan pengambilan dari API. Hanya untuk
     *                              command/penjadwal, bukan render halaman.
     * @return array{kurs: float, sumber: string, waktu: string}|null
     */
    public static function usd(bool $dariJaringan = false): ?array
    {
        $tersimpan = self::tersimpan();

        if ($tersimpan !== null || ! $dariJaringan) {
            return $tersimpan;
        }

        return self::perbarui();
    }

    /**
     * Ambil kurs terbaru dari sumber publik lalu simpan.
     *
     * Dipanggil oleh command terjadwal. Kegagalan tidak melempar exception:
     * kurs lama (bila ada) tetap dipakai sampai percobaan berikutnya.
     *
     * @return array{kurs: float, sumber: string, waktu: string}|null
     */
    public static function perbarui(): ?array
    {
        // Sumber tanpa kunci API. Bila gagal, tidak ada galat yang dilempar:
        // halaman harus tetap tampil.
        try {
            // Host .app mengalihkan (301) ke .dev; jalur /latest pindah ke /v1.
            // Memakai alamat lama berarti setiap permintaan kena pengalihan,
            // dan Laravel Http tidak mengikutinya — hasilnya selalu kosong.
            $jawab = Http::timeout(4)->retry(1, 200)->get('https://api.frankfurter.dev/v1/latest', [
                'base' => 'USD',
                'symbols' => 'IDR',
            ]);

            if ($jawab->ok()) {
                $kurs = (float) ($jawab->json('rates.IDR') ?? 0);

                if ($kurs > 0) {
                    return self::simpan($kurs, 'frankfurter.dev');
                }
            }
        } catch (\Throwable) {
            // Diabaikan dengan sengaja.
        }

        // Sumber kedua: open.er-api.com (tanpa kunci).
        try {
            $jawab = Http::timeout(4)->get('https://open.er-api.com/v6/latest/USD');

            if ($jawab->ok()) {
                $kurs = (float) ($jawab->json('rates.IDR') ?? 0);

                if ($kurs > 0) {
                    return self::simpan($kurs, 'open.er-api.com');
                }
            }
        } catch (\Throwable) {
            // Diabaikan dengan sengaja.
        }

        return null;
    }

    private static function simpan(float $kurs, string $sumber): array
    {
        $data = [
            'kurs' => $kurs,
            'sumber' => $sumber,
            'waktu' => now()->toAtomString(),
        ];

        Cache::put(self::KUNCI, $data, now()->addHours(6));

        return $data;
    }
}
