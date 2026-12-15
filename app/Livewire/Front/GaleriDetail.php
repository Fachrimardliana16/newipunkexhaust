<?php

namespace App\Livewire\Front;

use App\Models\Product;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Detail foto galeri, terpisah dari halaman produk.
 *
 * Galeri bukan katalog: halaman ini hanya menampilkan foto, judul, kategori,
 * dan deskripsi singkat. Tidak ada harga, varian, atau tombol keranjang.
 */
class GaleriDetail extends Component
{
    public Product $product;

    public function mount(Product $product): void
    {
        abort_unless($product->is_published, 404);

        $this->product = $product->load(['media', 'category']);

        abort_if($this->product->media->isEmpty(), 404);
    }

    public function render(): View
    {
        $toko = Pengaturan::instance();

        return view('livewire.front.galeri-detail', [
            'foto' => $this->product->media,
        ])->title($this->product->judul().' · '.__('site.nav.gallery').' · '.$toko->teks('site_name'))
            ->layoutData([
                'kanonikal' => route('front.gallery.show', $this->product),
            ]);
    }
}
