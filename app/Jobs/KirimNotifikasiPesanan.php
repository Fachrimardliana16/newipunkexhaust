<?php

namespace App\Jobs;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Titik masuk notifikasi pesanan ke pembeli.
 *
 * Kelas ini tidak lagi mengirim apa pun sendiri. Ia hanya meneruskan satu
 * kejadian ke dua job kanal yang independen: surel dan WhatsApp. Pemisahan
 * ini penting karena antrean mengulang job berdasarkan kegagalan job itu
 * sendiri; bila kedua kanal digabung, WhatsApp yang gagal akan mengulang
 * surel yang sudah terkirim.
 */
final class KirimNotifikasiPesanan
{
    /**
     * Kejadian yang memicu notifikasi.
     *
     * Empat tahap utama ditambah tiga kejadian transaksional yang perlu
     * diketahui pembeli: pembatalan, ongkir siap, dan bukti bayar ditolak.
     */
    public const KEJADIAN_DIBUAT = 'dibuat';

    public const KEJADIAN_DIBAYAR = 'dibayar';

    public const KEJADIAN_DIKIRIM = 'dikirim';

    /** Penutup transaksi: barang sudah diterima pembeli. */
    public const KEJADIAN_SELESAI = 'selesai';

    /** Pesanan dibatalkan, baik oleh admin maupun otomatis. */
    public const KEJADIAN_DIBATALKAN = 'dibatalkan';

    /** Ongkir internasional sudah ditetapkan dan total diperbarui. */
    public const KEJADIAN_ONGKIR = 'ongkir';

    /** Bukti transfer ditolak; pembeli perlu mengunggah ulang. */
    public const KEJADIAN_BUKTI_DITOLAK = 'bukti_ditolak';

    /**
     * Antrekan kedua kanal.
     *
     * Nama `dispatch` dipertahankan agar seluruh pemanggil lama tidak perlu
     * berubah. Kedua job masuk antrean terpisah dan masing-masing memiliki
     * percobaan ulang sendiri. `catatan` dipakai untuk alasan pembatalan atau
     * penolakan bukti yang perlu dibaca pembeli.
     */
    public static function dispatch(int $pesananId, string $kejadian, ?string $catatan = null): void
    {
        // Kegagalan memasukkan job ke antrean tidak boleh membatalkan pesanan
        // yang sudah tersimpan. Masing-masing kanal dicoba terpisah agar satu
        // kegagalan tidak mencegah kanal lainnya.
        try {
            KirimSurelPesanan::dispatch($pesananId, $kejadian, $catatan);
        } catch (Throwable $e) {
            Log::error('Gagal mengantrekan notifikasi surel pesanan', [
                'pesanan_id' => $pesananId,
                'kejadian' => $kejadian,
                'sebab' => $e->getMessage(),
            ]);
        }

        try {
            KirimWhatsappPesanan::dispatch($pesananId, $kejadian, $catatan);
        } catch (Throwable $e) {
            Log::error('Gagal mengantrekan notifikasi WhatsApp pesanan', [
                'pesanan_id' => $pesananId,
                'kejadian' => $kejadian,
                'sebab' => $e->getMessage(),
            ]);
        }
    }
}
