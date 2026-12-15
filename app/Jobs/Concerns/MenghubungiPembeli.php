<?php

namespace App\Jobs\Concerns;

use App\Models\Order;
use App\Support\SurelAman;

/**
 * Data kontak pembeli untuk job notifikasi.
 *
 * Dipakai bersama oleh job surel dan WhatsApp. Kedua kanal sengaja dipisah
 * menjadi job tersendiri supaya kegagalan salah satu tidak mengulang kanal
 * yang sudah berhasil.
 */
trait MenghubungiPembeli
{
    /**
     * Nama pembeli. Pesanan tamu tidak punya akun, jadi namanya diambil dari
     * snapshot alamat pengiriman — satu-satunya tempat nama itu tersimpan.
     */
    protected function namaPembeli(Order $pesanan): string
    {
        $snapshot = (array) $pesanan->shipping_address_snapshot;
        $nama = $snapshot['recipient_name'] ?? $snapshot['name'] ?? null;

        return filled($nama) ? (string) $nama : ($pesanan->user->name ?? 'Customer');
    }

    protected function surelPembeli(Order $pesanan): ?string
    {
        $surel = $pesanan->guest_email ?: $pesanan->user?->email;

        return SurelAman::valid($surel) ? (string) $surel : null;
    }

    protected function teleponPembeli(Order $pesanan): ?string
    {
        $telepon = $pesanan->guest_phone ?: $pesanan->user?->phone_number;

        return filled($telepon) ? (string) $telepon : null;
    }

    /** Fonnte meminta nomor tanpa tanda baca, diawali kode negara. */
    protected function normalkanTelepon(string $nomor): string
    {
        $bersih = preg_replace('/[^0-9]/', '', $nomor) ?: '';

        if (str_starts_with($bersih, '0')) {
            return '62'.substr($bersih, 1);
        }

        if (str_starts_with($bersih, '8')) {
            return '62'.$bersih;
        }

        return $bersih;
    }
}
