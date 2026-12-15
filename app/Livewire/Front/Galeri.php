<?php

namespace App\Livewire\Front;

use App\Models\GalleryItem;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Halaman galeri terpisah dari katalog produk.
 *
 * Isinya berasal dari tabel `gallery_items` yang dikelola admin lewat menu
 * Gallery, bukan lagi diambil langsung dari produk.
 */
class Galeri extends Component
{
    public function render(): View
    {
        $toko = Pengaturan::instance();

        $galeri = GalleryItem::query()->aktif()->get();

        return view('livewire.front.galeri', [
            'galeri' => $galeri,
        ])->title(__('site.nav.gallery').' · '.$toko->teks('site_name'))
            ->layoutData([
                'kanonikal' => route('front.gallery'),
                'ringkasanAi' => __('site.home.gallery_subtitle'),
            ]);
    }
}
