<?php

namespace App\Livewire\Front;

use App\Models\GalleryItem;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Detail satu item galeri. Terpisah total dari halaman produk: hanya foto,
 * judul, kategori, dan deskripsi.
 */
class GaleriDetail extends Component
{
    public GalleryItem $galeri;

    public function mount(GalleryItem $galeri): void
    {
        abort_unless($galeri->is_active, 404);

        $this->galeri = $galeri;
    }

    public function render(): View
    {
        $toko = Pengaturan::instance();

        return view('livewire.front.galeri-detail')
            ->title($this->galeri->title.' · '.__('site.nav.gallery').' · '.$toko->teks('site_name'))
            ->layoutData([
                'kanonikal' => route('front.gallery.show', $this->galeri),
            ]);
    }
}
