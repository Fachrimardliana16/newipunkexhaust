<?php

namespace App\Mail;

use App\Models\ContactMessage;
use App\Support\Pengaturan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email ke admin saat pengunjung mengirim pesan lewat halaman kontak.
 *
 * Sebelumnya pesan hanya masuk ke panel; pemilik toko baru tahu setelah
 * membuka daftar pesan. Untuk pertanyaan calon pembeli, keterlambatan beberapa
 * jam saja sudah cukup untuk kehilangan penjualan.
 */
class PesanKontakAdmin extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly ContactMessage $pesan,
    ) {}

    public function envelope(): Envelope
    {
        $toko = Pengaturan::instance();
        $nama = (string) $toko->teks('site_name', 'Ipunk Exhaust');
        $subjek = filled($this->pesan->subject)
            ? trim(preg_replace('/[\r\n]+/', ' ', (string) $this->pesan->subject) ?? '')
            : 'Contact form';

        if ($subjek === '') {
            $subjek = 'Contact form';
        }
        $pengirim = trim(preg_replace('/[\r\n]+/', ' ', (string) $this->pesan->name) ?? '');

        if ($pengirim === '') {
            $pengirim = 'Customer';
        }

        return new Envelope(
            subject: sprintf('[%s] %s · %s', $nama, $subjek, $pengirim),
            replyTo: [
                new Address(
                    (string) $this->pesan->email,
                    $pengirim,
                ),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.pesan-kontak-admin',
            with: [
                'pesan' => $this->pesan,
                'toko' => Pengaturan::instance(),
                'urlPanel' => route('admin.messages.index'),
            ],
        );
    }
}
