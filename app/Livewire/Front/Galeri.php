<?php

namespace App\Livewire\Front;

use App\Models\GalleryItem;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Halaman galeri terpisah dari katalog produk.
 *
 * Isinya berasal dari tabel `gallery_items` yang dikelola admin lewat menu
 * Gallery, bukan lagi diambil langsung dari produk.
 */
class Galeri extends Component
{
    use WithPagination;

    public int $perHalaman = 12;

    public function render(): View
    {
        $toko = Pengaturan::instance();

        $galeri = GalleryItem::query()->aktif()->paginate($this->perHalaman);

        return view('livewire.front.galeri', [
            'galeri' => $galeri,
        ])->title(__('site.nav.gallery').' · '.$toko->teks('site_name'))
            ->layoutData([
                'kanonikal' => route('front.gallery'),
                'ringkasanAi' => __('site.home.gallery_subtitle'),
            ]);
    }
}
