<?php

namespace App\Livewire\Front;

use App\Models\Product;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Halaman galeri terpisah dari katalog produk.
 *
 * Katalog (/products) adalah tempat membeli; galeri (/gallery) adalah tempat
 * melihat foto seluruh produk terbit yang punya media. Setiap foto tetap
 * menaut ke halaman detail produknya.
 */
class Galeri extends Component
{
    public function render(): View
    {
        $toko = Pengaturan::instance();

        $produk = Product::query()
            ->terbit()
            ->whereHas('media')
            ->with(['media', 'category'])
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->get();

        return view('livewire.front.galeri', [
            'produk' => $produk,
        ])->title(__('site.nav.gallery').' · '.$toko->teks('site_name'))
            ->layoutData([
                'kanonikal' => route('front.gallery'),
                'ringkasanAi' => __('site.home.gallery_subtitle'),
            ]);
    }
}
