<?php

namespace App\Support;

use App\Models\Order;
use App\Services\Pembayaran\PembayaranManual;
use Illuminate\Support\Str;

/**
 * Isi email transaksional yang dapat diatur dari tab Settings → Email Templates.
 *
 * Setiap kolom berisi teks bawaan yang sama dengan yang selama ini dikirim.
 * Admin cukup menyunting teksnya; bila kolom dikosongkan, teks bawaan di bawah
 * ini yang dipakai otomatis — jadi menghapus isi kolom sama dengan
 * mengembalikannya ke default. Template inti (tabel barang, alamat, tombol)
 * tetap berasal dari berkas Blade supaya struktur transaksi tidak rusak.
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
        '{payment_deadline_line}',
        '{payment_instructions}',
        '{processing_time}',
        '{courier}',
        '{tracking_number}',
        '{contact_link}',
        '{contact_email}',
    ];

    /**
     * Teks bawaan untuk setiap kunci template.
     *
     * @return array<string, string>
     */
    public static function semuaBawaan(): array
    {
        return [
            'email_pembeli_dibuat' => <<<'TXT'
Thank you for your order **{order_number}**. We have received it and it is awaiting payment.

**Order total: {total}**
Payment method: **{payment_method}**

{payment_deadline_line}

{payment_instructions}
TXT,
            'email_pembeli_dibayar' => <<<'TXT'
Thank you — we have received your payment for order **{order_number}**.

Our team is preparing your order now. Production and preparation usually take **{processing_time}** before it is handed to the courier. We will send you another email with the courier and tracking number as soon as it ships.
TXT,
            'email_pembeli_dikirim' => 'Order **{order_number}** has been shipped and is on its way to you.',
            'email_pembeli_selesai' => 'Order **{order_number}** is complete. Thank you for shopping with us.',
            'email_pembeli_dibatalkan' => 'Order **{order_number}** has been cancelled.',
            'email_pembeli_ongkir' => 'The international shipping cost for order **{order_number}** has been set. The total is now **{total}**, and you can continue payment from your order page.',
            'email_pembeli_bukti_ditolak' => 'We could not verify the payment proof for order **{order_number}**. Please upload a clearer copy from your order page.',
            'email_pembeli_footer' => <<<'TXT'
Need help? Contact us at {contact_link}.

Regards,

{site_name}
TXT,
            'email_admin_baru' => 'A new order has arrived. Verify the payment and process it from the panel.',
            'email_admin_selesai' => 'This order has been completed.',
            'email_admin_footer' => '{site_name}',
        ];
    }

    public static function bawaan(string $kunci): string
    {
        return self::semuaBawaan()[$kunci] ?? '';
    }

    /** Apakah kunci termasuk kolom Email Templates. */
    public static function kunciTemplate(): array
    {
        return array_keys(self::semuaBawaan());
    }

    public static function pelanggan(string $kejadian, Order $pesanan, string $nama): string
    {
        return self::teks('email_pembeli_'.$kejadian, $pesanan, $nama);
    }

    public static function admin(string $kejadian, Order $pesanan, string $nama): string
    {
        return self::teks('email_admin_'.$kejadian, $pesanan, $nama);
    }

    public static function footerPelanggan(Order $pesanan, string $nama): string
    {
        return self::teks('email_pembeli_footer', $pesanan, $nama);
    }

    public static function footerAdmin(Order $pesanan, string $nama): string
    {
        return self::teks('email_admin_footer', $pesanan, $nama);
    }

    /** Ubah teks markdown menjadi HTML email yang aman (HTML mentah diloloskan). */
    public static function html(string $teks): string
    {
        if (trim($teks) === '') {
            return '';
        }

        return (string) Str::markdown($teks, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }

    private static function teks(string $kunci, Order $pesanan, string $nama): string
    {
        $toko = Pengaturan::instance();
        $teks = trim((string) $toko->teks($kunci, ''));

        if ($teks === '') {
            $teks = trim(self::bawaan($kunci));
        }

        if ($teks === '') {
            return '';
        }

        $emailToko = trim((string) $toko->teks('contact_email', ''));

        $contactLink = self::tautanKontak($toko, $emailToko);

        $pengganti = [
            '{order_number}' => (string) $pesanan->order_number,
            '{customer_name}' => $nama,
            '{total}' => dolar($pesanan->grand_total),
            '{site_name}' => $toko->teks('site_name', 'Ipunk Exhaust'),
            '{status}' => $pesanan->status?->label() ?? '',
            '{payment_method}' => $pesanan->payment_method?->value === 'paypal' ? 'PayPal' : 'Bank transfer',
            '{payment_deadline}' => $pesanan->expires_at?->format('d M Y, H:i T') ?? '-',
            '{payment_deadline_line}' => $pesanan->expires_at !== null
                ? 'Please complete payment before **'.$pesanan->expires_at->format('d M Y, H:i T').'**. Orders not paid by then are cancelled automatically.'
                : '',
            '{payment_instructions}' => self::instruksiPembayaran($pesanan),
            '{processing_time}' => trim((string) $toko->teks('order_processing_estimate', '1–2 business days')) ?: '1–2 business days',
            '{courier}' => trim((string) ($pesanan->shipping_courier ?? '')) ?: '-',
            '{tracking_number}' => trim((string) ($pesanan->tracking_number ?? '')) ?: 'Will be updated soon',
            '{contact_link}' => $contactLink,
            '{contact_email}' => $emailToko,
        ];

        $hasil = strtr($teks, $pengganti);

        // Baris kosong sisa placeholder yang tidak berlaku (mis. batas waktu
        // pembayaran untuk pesanan tanpa expires_at) dirapatkan.
        return trim(preg_replace("/\n{3,}/", "\n\n", $hasil) ?? $hasil);
    }

    private static function tautanKontak(Pengaturan $toko, string $emailToko): string
    {
        $teleponToko = trim((string) ($toko->teks('phone_number') ?: $toko->teks('whatsapp_number')));
        $bagian = [];

        if ($emailToko !== '') {
            $bagian[] = '['.$emailToko.'](mailto:'.$emailToko.')';
        }

        if ($teleponToko !== '') {
            $bagian[] = $teleponToko;
        }

        return $bagian !== []
            ? implode(' or ', $bagian)
            : '[our contact page]('.route('front.contact').')';
    }

    private static function instruksiPembayaran(Order $pesanan): string
    {
        if ($pesanan->payment_method?->value === 'paypal') {
            return 'You can complete your payment securely through PayPal using the button below.';
        }

        if ($pesanan->payment_method?->value === 'manual') {
            $manual = app(PembayaranManual::class);

            if ($manual->rekeningLengkap()) {
                return 'Transfer the order total to the account below, then upload your payment receipt from the order page.';
            }
        }

        return 'Complete the payment using the instructions on your order page.';
    }
}
