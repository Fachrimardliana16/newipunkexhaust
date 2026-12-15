<?php

namespace App\Mail;

use App\Support\Pengaturan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Email uji SMTP dengan tema HTML yang sama seperti email pesanan. */
class EmailUji extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $tujuan) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Test email · SMTP configuration works');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.uji',
            with: [
                'toko' => Pengaturan::instance(),
                'tujuan' => $this->tujuan,
                'waktu' => now(),
            ],
        );
    }
}
