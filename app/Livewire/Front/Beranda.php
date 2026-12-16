<?php

namespace App\Livewire\Front;

use App\Models\Category;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductLike;
use App\Support\CacheKatalog;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.front')]
class Beranda extends Component
{
    public function render(): View
    {
        $toko = Pengaturan::instance();

        // Beranda adalah halaman yang paling sering dibuka dan paling jarang
        // berubah. Seluruh isinya diingat 10 menit; kunci cache memuat versi
        // katalog, jadi perubahan produk dari panel langsung menyegarkannya.
        $isi = CacheKatalog::ingat('home:isi', [], 600, function () use ($toko): array {
            $batasProduk = max(4, min(12, (int) $toko->angka('featured_count', 8)));
            $dasarProduk = Product::query()
                ->terbit()
                ->with(['media', 'variants', 'category']);

            // Produk unggulan tampil lebih dulu; bila belum ada satu pun produk
            // ditandai unggulan, tampilkan produk terbit terbaru agar section
            // katalog di beranda tidak hilang.
            $unggulan = (clone $dasarProduk)
                ->unggulan()
                ->orderByDesc('published_at')
                ->take($batasProduk)
                ->get();

            if ($unggulan->isEmpty()) {
                $unggulan = (clone $dasarProduk)
                    ->orderByDesc('published_at')
                    ->take($batasProduk)
                    ->get();
            }

            return [
            'unggulan' => $unggulan,

            'slides' => HeroSlide::query()->tayang()->get(),

            'kategori' => Category::query()
                ->aktif()
                ->terurut()
                ->whereHas('products', fn ($q) => $q->terbit())
                ->take(6)
                ->get(),

            'faq' => Faq::query()->beranda()->get(),

            // Galeri kini data mandiri, bukan turunan produk.
            'galeri' => GalleryItem::query()->aktif()->take(5)->get(),
            ];
        });

        $gambarHero = $this->gambarHeroPertama($isi['slides'], $isi['unggulan']);
        $gambarHeroMobile = $this->gambarHeroPertamaMobile($isi['slides']);
        $judulSitus = $toko->teks('site_name').' · '.$toko->teks('site_tagline');
        $deskripsiSitus = $toko->teks('site_description', __('site.brand.tagline'));

        return view('livewire.front.beranda', [
            'slides' => $isi['slides'],
            'unggulan' => $isi['unggulan'],
            'kategori' => $isi['kategori'],
            'galeri' => $isi['galeri'],
            'faq' => $isi['faq'],
            'angka' => $this->angkaNyata(),
            'suka' => ProductLike::propsUntuk(
                $isi['unggulan'],
                auth()->user(),
                session()->getId(),
            ),
        ])
            ->layoutData([
                'kanonikal' => route('front.home'),

                // Gambar terbesar di layar pertama. Slide video memakai poster;
                // URL video tidak boleh masuk ke preload gambar.
                'heroPertama' => $gambarHero,
                'heroPertamaMobile' => $gambarHeroMobile,

                // Beranda adalah halaman yang paling sering dibagikan, tetapi
                // sebelumnya hanya mengirim og:url. Tanpa judul, deskripsi,
                // dan gambar, pratinjau di WhatsApp/Facebook/X kosong.
                'metaOg' => [
                    'tipe' => 'website',
                    'judul' => $judulSitus,
                    'deskripsi' => $deskripsiSitus,
                    'gambar' => filled($gambarHero) ? url($gambarHero) : null,
                    'alt' => $toko->teks('site_name'),
                ],

                'ringkasanAi' => $this->ringkasanAi(),

                // Satu sumber untuk FAQ yang tampil dan FAQ terstruktur.
                'faq' => $this->faqTerstruktur($isi['faq']),
            ])
            ->title($judulSitus);
    }

    /**
     * @param  Collection<int, HeroSlide>  $slides
     * @param  Collection<int, Product>  $unggulan
     */
    private function gambarHeroPertama($slides, $unggulan): ?string
    {
        $slide = $slides->first();

        if ($slide !== null) {
            if ($slide->media_type === 'video') {
                return $slide->urlMedia('poster');
            }

            $url = $slide->urlMedia('full');

            if (filled($url)) {
                return $url;
            }
        }

        $media = $unggulan->first()?->gambarUtama();

        return $media ? $media->url('card') : null;
    }

    /**
     * Varian mobile slide hero pertama, bila ada. Preload desktop tanpa
     * pembatas media membuat ponsel mengunduh gambar 1600px yang tidak pernah
     * dipakai karena <picture> memilih sumber mobile.
     */
    private function gambarHeroPertamaMobile($slides): ?string
    {
        $slide = $slides->first();

        if ($slide === null || $slide->media_type === 'video') {
            return null;
        }

        $url = $slide->urlMedia('mobile');

        return filled($url) ? $url : null;
    }

    /**
     * @return array<string, int>
     */
    private function angkaNyata(): array
    {
        return CacheKatalog::ingat('statistik.toko', [], 600, fn () => [
            'produk' => Product::query()->terbit()->count(),
            'pesanan' => Order::query()->where('status', 'completed')->count(),
            'kategori' => Category::query()->aktif()->count(),
        ]);
    }

    /**
     * Ringkasan untuk mesin jawaban (GEO). Disusun dari fakta pengaturan.
     */
    private function ringkasanAi(): string
    {
        $p = app(Pengaturan::class);
        $nama = $p->teks('site_name', __('site.brand.fallback_name'));
        $deskripsi = $p->teks('site_description', '');
        $jam = $p->teks('operational_hours', '');
        $alamat = $p->teks('address_full', '');

        $bagian = [];

        $bagian[] = $nama.($deskripsi !== '' ? ' is '.lcfirst($deskripsi).'.' : '.');

        if ($alamat !== '') {
            $bagian[] = 'Located at '.$alamat.'.';
        }

        if ($jam !== '') {
            $bagian[] = 'Open '.$jam.'.';
        }

        $bagian[] = 'Custom exhaust systems can be ordered directly on the site or through WhatsApp, without creating an account.';

        return implode(' ', $bagian);
    }

    /**
     * FAQ terstruktur memakai pertanyaan dan jawaban yang benar-benar tampil.
     *
     * @param  Collection<int, Faq>  $faq
     * @return array<string, string>
     */
    private function faqTerstruktur($faq): array
    {
        $daftar = [];

        foreach ($faq as $item) {
            $pertanyaan = trim($item->pertanyaan());
            $jawaban = trim($item->jawaban());

            if ($pertanyaan !== '' && $jawaban !== '') {
                $daftar[$pertanyaan] = $jawaban;
            }
        }

        return $daftar;
    }
}
