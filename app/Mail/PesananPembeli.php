<?php

namespace App\Mail;

use App\Enums\MetodePembayaran;
use App\Enums\StatusPesanan;
use App\Models\Order;
use App\Services\Pembayaran\PembayaranManual;
use App\Support\Pengaturan;
use App\Support\TemplateEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email ke pembeli untuk setiap tahap pesanan.
 *
 * Satu kelas untuk semua tahap pesanan, bukan kelas terpisah: isinya berbeda
 * hanya pada judul, kalimat pembuka, dan satu-dua baris tambahan. Memisahkannya
 * menjadi banyak kelas berarti banyak berkas yang 90% isinya sama, dan setiap
 * perubahan tata letak harus disalin ke semuanya.
 *
 * Yang tetap SAMA di semua kejadian: rincian pesanan, alamat pengiriman, dan
 * nomor pesanan. Itulah yang dicari pembeli ketika membuka email seperti ini —
 * bukan kata sambutan.
 */
class PesananPembeli extends Mailable
{
    use Queueable, SerializesModels;

    public const DIBUAT = 'dibuat';

    public const DIBAYAR = 'dibayar';

    public const DIKIRIM = 'dikirim';

    public const SELESAI = 'selesai';

    /** Pesanan dibatalkan, baik oleh admin maupun otomatis. */
    public const DIBATALKAN = 'dibatalkan';

    /** Ongkir internasional sudah ditetapkan dan total diperbarui. */
    public const ONGKIR = 'ongkir';

    /** Bukti transfer ditolak; pembeli perlu mengunggah ulang. */
    public const BUKTI_DITOLAK = 'bukti_ditolak';

    public function __construct(
        public readonly Order $pesanan,
        public readonly string $kejadian,
        public readonly ?string $catatan = null,
    ) {}

    public function envelope(): Envelope
    {
        $toko = Pengaturan::instance();
        $nama = (string) $toko->teks('site_name', 'Ipunk Exhaust');

        $judul = match ($this->kejadian) {
            self::DIBAYAR => 'Payment received',
            self::DIKIRIM => 'Order shipped',
            self::SELESAI => 'Order completed',
            self::DIBATALKAN => 'Order cancelled',
            self::ONGKIR => 'Shipping quote ready',
            self::BUKTI_DITOLAK => 'Payment proof needs attention',
            default => 'Order placed — awaiting payment',
        };

        return new Envelope(
            subject: $judul.' · '.$this->pesanan->order_number.' · '.$nama,
        );
    }

    public function content(): Content
    {
        $toko = Pengaturan::instance();
        $snapshot = (array) $this->pesanan->shipping_address_snapshot;
        $urlPesanan = route('front.order.success', $this->pesanan);
        $bayarPaypal = $this->pesanan->payment_method === MetodePembayaran::Paypal
            && $this->pesanan->status === StatusPesanan::Pending;

        $emailToko = trim((string) $toko->teks('contact_email', ''));
        $teleponToko = trim((string) ($toko->teks('phone_number') ?: $toko->teks('whatsapp_number')));
        $nama = (string) ($snapshot['recipient_name'] ?? 'Customer');

        return new Content(
            markdown: 'mail.pesanan-pembeli',
            with: [
                'kejadian' => $this->kejadian,
                'pesanan' => $this->pesanan,
                'catatan' => $this->catatan,
                'nama' => $nama,
                'pesanUtamaHtml' => TemplateEmail::html(TemplateEmail::pelanggan($this->kejadian, $this->pesanan, $nama)),
                'footerKustomHtml' => TemplateEmail::html(TemplateEmail::footerPelanggan($this->pesanan, $nama)),
                'toko' => $toko,
                'urlLacak' => route('front.track', ['kode' => $this->pesanan->order_number]),
                'urlPesanan' => $urlPesanan,
                'urlBayar' => $bayarPaypal ? route('front.paypal.start', $this->pesanan) : $urlPesanan,
                'urlKontak' => route('front.contact'),
                'emailToko' => $emailToko,
                'teleponToko' => $teleponToko,
                'estimasiProses' => trim((string) $toko->teks('order_processing_estimate', '1–2 business days')) ?: '1–2 business days',
                'pengiriman' => [
                    'kurir' => trim((string) ($this->pesanan->shipping_courier ?? '')),
                    'layanan' => trim((string) ($this->pesanan->shipping_service ?? '')),
                    'resi' => trim((string) ($this->pesanan->tracking_number ?? '')),
                ],
                'rekening' => $this->rekening(),
                'alamat' => $this->alamat($snapshot),
            ],
        );
    }

    /**
     * Rekening tujuan, hanya untuk pesanan manual yang belum dibayar.
     *
     * Sumbernya `PembayaranManual`, bukan kolom `bank_*` lama. Kolom lama
     * tidak pernah dibaca halaman pembayaran, sehingga email bisa menyebut
     * rekening yang berbeda dari yang dilihat pembeli di situs.
     */
    private function rekening(): ?array
    {
        if ($this->kejadian !== self::DIBUAT) {
            return null;
        }

        if ($this->pesanan->payment_method !== MetodePembayaran::Manual) {
            return null;
        }

        $manual = app(PembayaranManual::class);

        if (! $manual->rekeningLengkap()) {
            return null;
        }

        $rekening = $manual->rekeningTujuan();

        return [
            'bank' => $rekening['bank'],
            'nomor' => $rekening['nomor'],
            'atas_nama' => $rekening['atas_nama'],
        ];
    }

    /** @param array<string, mixed> $s */
    private function alamat(array $s): string
    {
        $baris = array_filter([
            $s['recipient_name'] ?? null,
            $s['phone_number'] ?? null,
            $s['address_line_1'] ?? null,
            $s['address_line_2'] ?? null,
            trim(implode(', ', array_filter([
                $s['city'] ?? null,
                $s['state_province'] ?? null,
                $s['postal_code'] ?? null,
            ]))),
        ]);

        return implode("\n", $baris);
    }
}
