<?php

namespace App\Mail;

use App\Models\Product;
use App\Support\HargaDolar;
use App\Support\Pengaturan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Email promosi ke pembeli lama, opsional dengan kartu produk. */
class EmailBlast extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $subjek,
        public readonly string $isi,
        public readonly ?int $produkId = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjek);
    }

    public function content(): Content
    {
        $produk = null;
        $foto = null;
        $harga = null;
        $urlProduk = route('front.products.index');

        if ($this->produkId !== null) {
            $produk = Product::query()
                ->terbit()
                ->with(['media', 'variants', 'category'])
                ->find($this->produkId);

            if ($produk !== null) {
                $foto = $produk->gambarUtama();
                $harga = HargaDolar::mulai($produk);
                $urlProduk = route('front.products.show', $produk);
            }
        }

        return new Content(
            markdown: 'mail.email-blast',
            with: [
                'toko' => Pengaturan::instance(),
                'subjek' => $this->subjek,
                'isi' => $this->isi,
                'produk' => $produk,
                'foto' => $foto,
                'harga' => $harga,
                'urlProduk' => $urlProduk,
            ],
        );
    }
}
