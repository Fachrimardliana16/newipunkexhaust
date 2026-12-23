<?php

namespace App\Support;

use App\Enums\GrupPengaturan;

/**
 * Daftar kunci pengaturan: satu sumber untuk seeder dan formulir panel.
 *
 * Formulir /admin/pengaturan dibangun dari baris tabel `settings`. Instalasi
 * baru yang belum di-seed karena itu menampilkan tab tanpa satu pun kolom.
 * Definisi di sini dipakai untuk membuat baris kosong saat tab pertama kali
 * dibuka, sehingga pemilik toko dapat mulai dari nol tanpa menjalankan
 * seeder berisi nilai contoh.
 *
 * Bentuk satu baris (posisional, sama seperti seeder lama):
 *   0 kunci, 1 nilai bawaan, 2 grup, 3 tipe, 4 label,
 *   5 terenkripsi, 6 publik, 7 opsi select (boleh tidak ada).
 */
class DefinisiPengaturan
{
    /** @return array<int, array<int, mixed>> */
    public static function semua(): array
    {
        $G = fn (GrupPengaturan $g) => $g->value;

        return [
            // ── Tab 1: Identity ───────────────────────────────────────
            ['site_name', 'Ipunk Exhaust', $G(GrupPengaturan::Identitas), 'text', 'Store name', false, true],
            ['site_tagline', 'Custom exhaust, measured before it is cut.', $G(GrupPengaturan::Identitas), 'text', 'Tagline', false, true],
            ['site_logo_light', null, $G(GrupPengaturan::Identitas), 'image', 'Light theme logo', false, true],
            ['site_logo_dark', null, $G(GrupPengaturan::Identitas), 'image', 'Dark theme logo', false, true],
            ['site_favicon', null, $G(GrupPengaturan::Identitas), 'image', 'Favicon', false, true],
            ['site_description', 'Custom and racing exhaust systems for street and track. Every unit is test-fitted before shipping.', $G(GrupPengaturan::Identitas), 'textarea', 'Meta description', false, true],

            // ── Tab 2: Page Content ───────────────────────────────────
            ['about_gambar', null, $G(GrupPengaturan::Konten), 'image', 'About the workshop image', false, true],
            ['about_judul', null, $G(GrupPengaturan::Konten), 'text', 'About page heading', false, true],
            ['about_proses', null, $G(GrupPengaturan::Konten), 'textarea', 'Process paragraph (About)', false, true],
            ['about_langkah_1_judul', null, $G(GrupPengaturan::Konten), 'text', 'Step 1 — heading', false, true],
            ['about_langkah_1_isi', null, $G(GrupPengaturan::Konten), 'textarea', 'Step 1 — body', false, true],
            ['about_langkah_2_judul', null, $G(GrupPengaturan::Konten), 'text', 'Step 2 — heading', false, true],
            ['about_langkah_2_isi', null, $G(GrupPengaturan::Konten), 'textarea', 'Step 2 — body', false, true],
            ['about_langkah_3_judul', null, $G(GrupPengaturan::Konten), 'text', 'Step 3 — heading', false, true],
            ['about_langkah_3_isi', null, $G(GrupPengaturan::Konten), 'textarea', 'Step 3 — body', false, true],
            ['cara_pesan_judul', null, $G(GrupPengaturan::Konten), 'text', 'Ordering steps section heading', false, true],
            ['cara_pesan_langkah_1', null, $G(GrupPengaturan::Konten), 'textarea', 'Ordering step 1', false, true],
            ['cara_pesan_langkah_2', null, $G(GrupPengaturan::Konten), 'textarea', 'Ordering step 2', false, true],
            ['cara_pesan_langkah_3', null, $G(GrupPengaturan::Konten), 'textarea', 'Ordering step 3', false, true],
            ['cara_pesan_langkah_4', null, $G(GrupPengaturan::Konten), 'textarea', 'Ordering step 4', false, true],
            ['layanan_judul', null, $G(GrupPengaturan::Konten), 'text', 'Services section heading', false, true],
            ['layanan_1_judul', null, $G(GrupPengaturan::Konten), 'text', 'Service 1 — heading', false, true],
            ['layanan_1_isi', null, $G(GrupPengaturan::Konten), 'textarea', 'Service 1 — body', false, true],
            ['layanan_2_judul', null, $G(GrupPengaturan::Konten), 'text', 'Service 2 — heading', false, true],
            ['layanan_2_isi', null, $G(GrupPengaturan::Konten), 'textarea', 'Service 2 — body', false, true],
            ['layanan_3_judul', null, $G(GrupPengaturan::Konten), 'text', 'Service 3 — heading', false, true],
            ['layanan_3_isi', null, $G(GrupPengaturan::Konten), 'textarea', 'Service 3 — body', false, true],
            ['cta_judul', null, $G(GrupPengaturan::Konten), 'text', 'Homepage CTA panel heading', false, true],
            ['cta_isi', null, $G(GrupPengaturan::Konten), 'textarea', 'Homepage CTA panel paragraph', false, true],

            // ── Tab 3: Contact and Location ───────────────────────────
            ['whatsapp_number', '628123456789', $G(GrupPengaturan::Kontak), 'text', 'WhatsApp number', false, true],
            ['whatsapp_message_template', 'Hi Ipunk Exhaust, I would like to ask about an exhaust.', $G(GrupPengaturan::Kontak), 'textarea', 'WhatsApp greeting template', false, true],
            ['contact_email', 'info@ipunkexhaust.com', $G(GrupPengaturan::Kontak), 'email', 'Public email', false, true],
            ['contact_email_cc', null, $G(GrupPengaturan::Kontak), 'email', 'Notification copy email', false, true],
            ['phone_number', null, $G(GrupPengaturan::Kontak), 'text', 'Office phone', false, true],
            ['operational_hours', 'Monday - Saturday, 08.00 - 17.00 WIB', $G(GrupPengaturan::Kontak), 'text', 'Operating hours', false, true],
            ['address_full', 'Workshop Ipunk Exhaust, Purbalingga, Central Java, Indonesia', $G(GrupPengaturan::Kontak), 'textarea', 'Full address', false, true],
            ['maps_embed', null, $G(GrupPengaturan::Kontak), 'textarea', 'Google Maps embed', false, true],
            ['maps_lat', null, $G(GrupPengaturan::Kontak), 'number', 'Latitude', false, true],
            ['maps_lng', null, $G(GrupPengaturan::Kontak), 'number', 'Longitude', false, true],

            // ── Tab 4: Social Media ───────────────────────────────────
            ['social_instagram', null, $G(GrupPengaturan::Sosial), 'url', 'Instagram', false, true],
            ['social_instagram_visible', '0', $G(GrupPengaturan::Sosial), 'boolean', 'Show Instagram', false, true],
            ['social_facebook', null, $G(GrupPengaturan::Sosial), 'url', 'Facebook', false, true],
            ['social_facebook_visible', '0', $G(GrupPengaturan::Sosial), 'boolean', 'Show Facebook', false, true],
            ['social_tiktok', null, $G(GrupPengaturan::Sosial), 'url', 'TikTok', false, true],
            ['social_tiktok_visible', '0', $G(GrupPengaturan::Sosial), 'boolean', 'Show TikTok', false, true],
            ['social_youtube', null, $G(GrupPengaturan::Sosial), 'url', 'YouTube', false, true],
            ['social_youtube_visible', '0', $G(GrupPengaturan::Sosial), 'boolean', 'Show YouTube', false, true],
            ['social_shopee', null, $G(GrupPengaturan::Sosial), 'url', 'Shopee', false, true],
            ['social_shopee_visible', '0', $G(GrupPengaturan::Sosial), 'boolean', 'Show Shopee', false, true],
            ['social_tokopedia', null, $G(GrupPengaturan::Sosial), 'url', 'Tokopedia', false, true],
            ['social_tokopedia_visible', '0', $G(GrupPengaturan::Sosial), 'boolean', 'Show Tokopedia', false, true],

            // ── Tab 5: Payment ────────────────────────────────────────
            ['payment_mode', 'paypal', $G(GrupPengaturan::Pembayaran), 'select', 'Payment mode', false, false, ['paypal', 'manual', 'both']],
            ['paypal_mode', 'sandbox', $G(GrupPengaturan::Pembayaran), 'select', 'Active PayPal environment', false, false, ['sandbox', 'live']],
            ['paypal_client_id_sandbox', null, $G(GrupPengaturan::Pembayaran), 'text', 'PayPal Sandbox Client ID', true, false],
            ['paypal_client_secret_sandbox', null, $G(GrupPengaturan::Pembayaran), 'text', 'PayPal Sandbox Client Secret', true, false],
            ['paypal_webhook_id_sandbox', null, $G(GrupPengaturan::Pembayaran), 'text', 'PayPal Sandbox Webhook ID', false, false],
            ['paypal_client_id_live', null, $G(GrupPengaturan::Pembayaran), 'text', 'PayPal Live Client ID', true, false],
            ['paypal_client_secret_live', null, $G(GrupPengaturan::Pembayaran), 'text', 'PayPal Live Client Secret', true, false],
            ['paypal_webhook_id_live', null, $G(GrupPengaturan::Pembayaran), 'text', 'PayPal Live Webhook ID', false, false],
            ['manual_bank_accounts', json_encode([
                ['bank' => 'BCA', 'number' => '1234567890', 'holder' => 'Ipunk Exhaust'],
                ['bank' => 'Mandiri', 'number' => '0987654321', 'holder' => 'Ipunk Exhaust'],
            ]), $G(GrupPengaturan::Pembayaran), 'json', 'Manual transfer accounts', true, false],
            ['tax_percent', '0', $G(GrupPengaturan::Pembayaran), 'number', 'Tax (%)', false, false],
            ['shipping_flat_rate', '0', $G(GrupPengaturan::Pembayaran), 'number', 'Flat shipping rate', false, false],
            // Daftar kurir dan kurir bawaan tidak lagi di sini: tabel couriers
            // yang mengaturnya (tautan pelacakan per kurir, urutan, dan status
            // aktif masing-masing), disunting lewat halaman Couriers.

            // ── Tab 6: Email (SMTP) ───────────────────────────────────
            ['mail_mailer', 'smtp', $G(GrupPengaturan::Email), 'select', 'Delivery method', false, false, ['smtp', 'log']],
            ['mail_host', '', $G(GrupPengaturan::Email), 'text', 'SMTP Host', false, false],
            ['mail_port', '587', $G(GrupPengaturan::Email), 'number', 'SMTP Port', false, false],
            ['mail_username', '', $G(GrupPengaturan::Email), 'text', 'SMTP Username', false, false],
            ['mail_password', '', $G(GrupPengaturan::Email), 'text', 'SMTP Password', true, false],
            ['mail_encryption', 'tls', $G(GrupPengaturan::Email), 'select', 'Encryption', false, false, ['tls', 'ssl', 'none']],
            ['mail_from_address', '', $G(GrupPengaturan::Email), 'text', 'Sender email', false, false],
            ['mail_from_name', '', $G(GrupPengaturan::Email), 'text', 'Sender name', false, false],
            ['admin_email', '', $G(GrupPengaturan::Email), 'text', 'Admin email (order recipient)', false, false],

            // ── Tab 6b: Email Templates ───────────────────────────────
            // Pesan tambahan per kejadian. Kosong berarti memakai teks bawaan
            // template; berisi berarti tampil sebagai kotak pesan di email.
            // Placeholder diganti saat email disusun (lihat TemplateEmail).
            ['email_pembeli_dibuat', TemplateEmail::bawaan('email_pembeli_dibuat'), $G(GrupPengaturan::TemplateEmail), 'textarea', 'Customer — Order received (awaiting payment)', false, false],
            ['email_pembeli_dibayar', TemplateEmail::bawaan('email_pembeli_dibayar'), $G(GrupPengaturan::TemplateEmail), 'textarea', 'Customer — Payment received', false, false],
            ['email_pembeli_dikirim', TemplateEmail::bawaan('email_pembeli_dikirim'), $G(GrupPengaturan::TemplateEmail), 'textarea', 'Customer — Order shipped', false, false],
            ['email_pembeli_selesai', TemplateEmail::bawaan('email_pembeli_selesai'), $G(GrupPengaturan::TemplateEmail), 'textarea', 'Customer — Order completed', false, false],
            ['email_pembeli_dibatalkan', TemplateEmail::bawaan('email_pembeli_dibatalkan'), $G(GrupPengaturan::TemplateEmail), 'textarea', 'Customer — Order cancelled', false, false],
            ['email_pembeli_ongkir', TemplateEmail::bawaan('email_pembeli_ongkir'), $G(GrupPengaturan::TemplateEmail), 'textarea', 'Customer — Shipping quote ready', false, false],
            ['email_pembeli_bukti_ditolak', TemplateEmail::bawaan('email_pembeli_bukti_ditolak'), $G(GrupPengaturan::TemplateEmail), 'textarea', 'Customer — Payment proof needs attention', false, false],
            ['email_pembeli_footer', TemplateEmail::bawaan('email_pembeli_footer'), $G(GrupPengaturan::TemplateEmail), 'textarea', 'Customer — Footer note (all customer emails)', false, false],
            ['email_admin_baru', TemplateEmail::bawaan('email_admin_baru'), $G(GrupPengaturan::TemplateEmail), 'textarea', 'Admin — New order alert', false, false],
            ['email_admin_selesai', TemplateEmail::bawaan('email_admin_selesai'), $G(GrupPengaturan::TemplateEmail), 'textarea', 'Admin — Order completed summary', false, false],
            ['email_admin_footer', TemplateEmail::bawaan('email_admin_footer'), $G(GrupPengaturan::TemplateEmail), 'textarea', 'Admin — Footer note (all admin emails)', false, false],

            // ── Tab 7: Notifications ──────────────────────────────────
            ['notif_item_stok_habis', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Out of stock', false, false],
            ['notif_item_stok_menipis', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Low stock', false, false],
            ['notif_item_pesanan_siap_kirim', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Order ready to ship', false, false],
            ['notif_item_hampir_batal', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Order about to be cancelled automatically', false, false],
            ['notif_item_masuk_keranjang', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Product added to cart', false, false],
            ['notif_kirim_dibuat', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Email/WhatsApp when an order is created', false, false],
            ['notif_kirim_dibayar', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Email/WhatsApp when an order is paid', false, false],
            ['notif_kirim_dikirim', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Email/WhatsApp when an order is shipped', false, false],
            ['notif_kirim_batal', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Email/WhatsApp when an order is cancelled', false, false],
            ['notif_kirim_ongkir', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Email/WhatsApp when a shipping quote is ready', false, false],
            ['notif_kirim_bukti_ditolak', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Email/WhatsApp when payment proof is rejected', false, false],
            ['notif_kirim_selesai', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Email/WhatsApp when an order is completed', false, false],
            ['notif_kirim_admin_baru', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Email to admin when a new order enters', false, false],
            ['notif_kirim_admin_selesai', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Email to admin when order completed', false, false],
            ['notif_push_perangkat', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Push to admin devices', false, false],
            ['notif_push_surel_cadangan', '1', $G(GrupPengaturan::Notifikasi), 'boolean', 'Backup email when push fails', false, false],

            // ── Tab 8: Advanced ───────────────────────────────────────
            ['maintenance_mode', '0', $G(GrupPengaturan::Lanjutan), 'boolean', 'Maintenance mode', false, true],
            ['maintenance_message', 'The site is down for brief maintenance.', $G(GrupPengaturan::Lanjutan), 'textarea', 'Maintenance message', false, true],
            ['analytics_id', null, $G(GrupPengaturan::Lanjutan), 'text', 'ID Analytics', false, true],
            ['meta_pixel_id', null, $G(GrupPengaturan::Lanjutan), 'text', 'ID Meta Pixel', false, true],
            ['order_prefix', 'IK', $G(GrupPengaturan::Lanjutan), 'text', 'Order number prefix', false, true],
            ['low_stock_threshold', '3', $G(GrupPengaturan::Lanjutan), 'number', 'Low stock threshold', false, true],
            ['date_format', 'd M Y', $G(GrupPengaturan::Lanjutan), 'text', 'Date format', false, true],
            ['order_processing_estimate', '1–2 business days', $G(GrupPengaturan::Lanjutan), 'text', 'Order processing estimate (email)', false, true],
            ['recaptcha_site_key', null, $G(GrupPengaturan::Lanjutan), 'text', 'reCAPTCHA site key (checkout & track)', false, true],
            ['recaptcha_secret_key', null, $G(GrupPengaturan::Lanjutan), 'text', 'reCAPTCHA secret key (checkout & track)', true, false],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    public static function untukGrup(string $grup): array
    {
        return array_values(array_filter(
            self::semua(),
            fn (array $b): bool => $b[2] === $grup,
        ));
    }
}
