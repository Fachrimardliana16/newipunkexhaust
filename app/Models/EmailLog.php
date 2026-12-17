<?php

namespace App\Models;

use App\Support\LogSurel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat satu email logis: penerima, jenis, status, dan penyebab kegagalan.
 *
 * Penerima, subjek, dan pesan galat SMTP bertipe terenkripsi karena dapat
 * memuat alamat surel atau nama pembeli.
 */
class EmailLog extends Model
{
    public const STATUS_MENGIRIM = 'mengirim';

    public const STATUS_TERKIRIM = 'terkirim';

    public const STATUS_GAGAL = 'gagal';

    protected $fillable = [
        'kunci',
        'jenis',
        'kejadian',
        'order_id',
        'penerima',
        'subjek',
        'status',
        'percobaan',
        'sebab',
        'galat',
        'terkirim_pada',
        'gagal_pada',
    ];

    protected function casts(): array
    {
        return [
            'penerima' => 'encrypted',
            'subjek' => 'encrypted',
            'galat' => 'encrypted',
            'percobaan' => 'integer',
            'terkirim_pada' => 'datetime',
            'gagal_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function gagal(): bool
    {
        return $this->status === self::STATUS_GAGAL;
    }

    public static function labelJenisUntuk(?string $jenis): string
    {
        return match ($jenis) {
            'pesanan_pembeli' => 'Order confirmation to buyer',
            'pesanan_admin' => 'New order alert to admin',
            'kontak_admin' => 'Contact form to admin',
            'email_blast' => 'Email blast',
            'email_uji' => 'Test email',
            'push_cadangan' => 'Admin push fallback email',
            default => 'Email',
        };
    }

    public function labelJenis(): string
    {
        return self::labelJenisUntuk($this->jenis);
    }

    public function labelKejadian(): ?string
    {
        if (blank($this->kejadian)) {
            return null;
        }

        return match ($this->kejadian) {
            'dibuat' => 'Order received',
            'dibayar' => 'Payment received',
            'dikirim' => 'Order shipped',
            'selesai' => 'Order completed',
            'dibatalkan' => 'Order cancelled',
            'ongkir' => 'Shipping quote ready',
            'bukti_ditolak' => 'Payment proof rejected',
            'baru' => 'New order',
            default => $this->kejadian,
        };
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            self::STATUS_TERKIRIM => 'Sent',
            self::STATUS_GAGAL => 'Failed',
            default => 'Sending',
        };
    }

    public function labelSebab(): ?string
    {
        if (! $this->gagal()) {
            return null;
        }

        return LogSurel::rincianSebab($this->sebab)['label'];
    }

    public function saranSebab(): ?string
    {
        if (! $this->gagal()) {
            return null;
        }

        return LogSurel::rincianSebab($this->sebab)['saran'];
    }

    /**
     * Kalimat yang dapat dipakai admin untuk menjelaskan kegagalan ke pembeli.
     * Hanya untuk email pesanan; email kontak/blast tidak punya pelanggan
     * yang menunggu konfirmasi transaksi.
     */
    public function pesanUntukPelanggan(): ?string
    {
        if (! $this->gagal() || $this->order_id === null) {
            return null;
        }

        $order = $this->order;

        if ($order === null) {
            return null;
        }

        $nomor = $order->order_number;
        $tautan = route('front.order.success', $order);

        return match ($this->sebab) {
            'batas_kirim' => 'Your order '.$nomor.' is safely recorded. The confirmation email could not be delivered because the store\'s daily email quota was reached. You can view your order at '.$tautan.' — we will also follow up via WhatsApp/phone if needed.',
            'koneksi', 'autentikasi', 'tls' => 'Your order '.$nomor.' is safely recorded, but the confirmation email could not be sent because of a temporary mail server problem. You can view your order at '.$tautan.' — our team will contact you via WhatsApp/phone if needed.',
            'penerima' => 'Your order '.$nomor.' is safely recorded, but the confirmation email was rejected by the mail server. Please check that your email address is correct. You can view your order at '.$tautan.'.',
            default => 'Your order '.$nomor.' is safely recorded. The confirmation email could not be sent right now. You can view your order at '.$tautan.'.',
        };
    }
}
