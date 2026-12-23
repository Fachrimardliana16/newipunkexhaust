<?php

namespace App\Support;

use App\Models\Order;

/**
 * Pembaca pesan tambahan email dari tab Settings → Email Templates.
 *
 * Template inti (rincian barang, alamat, tombol) tetap berasal dari berkas
 * Blade supaya struktur transaksi tidak rusak oleh salah ketik admin. Yang
 * dapat diatur di panel adalah pesan tambahan per kejadian dan footer — teks
 * yang memang berbeda antar toko — dengan placeholder yang diganti di sini.
 */
class TemplateEmail
{
    /** Token yang dikenali di semua kolom pesan email. */
    public const PLACEHOLDER = [
        '{order_number}',
        '{customer_name}',
        '{total}',
        '{site_name}',
        '{status}',
        '{payment_method}',
        '{payment_deadline}',
        '{processing_time}',
        '{courier}',
        '{tracking_number}',
    ];

    public static function pelanggan(string $kejadian, Order $pesanan, string $nama): string
    {
        return self::isi('email_pembeli_'.$kejadian, $pesanan, $nama);
    }

    public static function admin(string $kejadian, Order $pesanan, string $nama): string
    {
        return self::isi('email_admin_'.$kejadian, $pesanan, $nama);
    }

    public static function footerPelanggan(Order $pesanan, string $nama): string
    {
        return self::isi('email_pembeli_footer', $pesanan, $nama);
    }

    public static function footerAdmin(Order $pesanan, string $nama): string
    {
        return self::isi('email_admin_footer', $pesanan, $nama);
    }

    private static function isi(string $kunci, Order $pesanan, string $nama): string
    {
        $toko = Pengaturan::instance();
        $teks = trim((string) $toko->teks($kunci, ''));

        if ($teks === '') {
            return '';
        }

        return strtr($teks, [
            '{order_number}' => (string) $pesanan->order_number,
            '{customer_name}' => $nama,
            '{total}' => dolar($pesanan->grand_total),
            '{site_name}' => $toko->teks('site_name', 'Ipunk Exhaust'),
            '{status}' => $pesanan->status?->label() ?? '',
            '{payment_method}' => $pesanan->payment_method?->value === 'paypal' ? 'PayPal' : 'Bank transfer',
            '{payment_deadline}' => $pesanan->expires_at?->format('d M Y, H:i T') ?? '-',
            '{processing_time}' => trim((string) $toko->teks('order_processing_estimate', '1–2 business days')) ?: '1–2 business days',
            '{courier}' => trim((string) ($pesanan->shipping_courier ?? '')) ?: '-',
            '{tracking_number}' => trim((string) ($pesanan->tracking_number ?? '')) ?: 'Will be updated soon',
        ]);
    }
}
