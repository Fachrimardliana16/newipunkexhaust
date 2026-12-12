<?php

namespace App\Livewire\Front;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductLike;
use App\Models\ProductMedia;
use App\Support\Pengaturan;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Halaman kategori: /kategori/{slug}.
 *
 * Kenapa halaman tersendiri, bukan hanya `/produk?kategori=...`:
 *
 * Parameter pencarian mengaburkan topik. "knalpot vario" yang dijawab oleh satu
 * URL dengan judul, deskripsi, dan remah sendiri lebih mudah dipahami mesin
 * pencari daripada satu halaman katalog raksasa yang isinya berubah menurut
 * parameter. Halaman arahan per kategori juga satu-satunya tempat yang wajar
 * untuk menulis pengantar singkat — dan pengantar itulah yang dikutip mesin
 * jawaban saat orang bertanya "knalpot apa yang cocok untuk Vario 160".
 *
 * Isi pengantar dibangun dari data kategori + jumlah produk yang benar-benar
 * ada. Tidak ada teks karangan: kategori kosong tidak mendapat halaman.
 */
class Kategori extends Component
{
    use WithPagination;

    public string $slug = '';

    #[Url(as: 'urut', except: '')]
    public string $urut = 'terbaru';

    public function mount(string $slug): void
    {
        $this->slug = $slug;
    }

    public function updatedUrut(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $toko = app(Pengaturan::class);

        $kategori = Category::query()
            ->where('slug', $this->slug)
            ->where('is_active', true)
            ->first();

        // Kategori tidak ada atau tidak aktif: 404 sungguhan, bukan halaman
        // kosong. Halaman kosong yang diindeks menurunkan mutu domain.
        abort_if($kategori === null, 404);

        $produk = Product::query()
            ->terbit()
            ->where('category_id', $kategori->id)
            ->with(['media', 'variants', 'category'])
            ->when($this->urut === 'termurah', fn ($q) => $q->orderByRaw(
                '(select min(products.base_price_usd + coalesce(product_variants.price_adjustment_usd, 0))'
                .' from product_variants where product_variants.product_id = products.id'
                .' and product_variants.is_active = 1) asc',
            ))
            ->when($this->urut === 'termahal', fn ($q) => $q->orderByRaw(
                '(select min(products.base_price_usd + coalesce(product_variants.price_adjustment_usd, 0))'
                .' from product_variants where product_variants.product_id = products.id'
                .' and product_variants.is_active = 1) desc',
            ))
            ->when($this->urut === 'populer', fn ($q) => $q->orderByDesc('sold_count'))
            ->when($this->urut === 'terbaru', fn ($q) => $q->orderByDesc('published_at'))
            ->paginate(12);

        $jumlah = $produk->total();

        // Kategori aktif yang tidak punya produk terbit bukan halaman yang
        // layak diindeks: isinya kosong dan deskripsinya akan menyebut harga
        // mulai $0.00. Kembalikan 404 sampai produk pertama terbit.
        abort_if($jumlah === 0, 404);

        $namaKategori = $kategori->nama();
        $namaToko = $toko->teks('site_name', __('site.brand.fallback_name'));

        // Deskripsi: memakai deskripsi kategori bila ada. Bila kosong, disusun
        // dari fakta yang pasti: jumlah produk dan nama toko.
        $deskripsi = trim((string) $kategori->deskripsi());

        if ($deskripsi === '') {
            $deskripsi = $jumlah > 0
                ? "{$jumlah} {$namaKategori} options at {$namaToko}, built in our own workshop and shipped nationwide."
                : "{$namaKategori} at {$namaToko}.";
        }

        $hargaTerendah = $this->hargaTerendah($kategori);

        $ringkasan = "{$namaKategori} from {$namaToko}: "
            ."{$jumlah} products available"
            .($hargaTerendah !== null && $hargaTerendah > 0
                ? ', starting at '.dolar($hargaTerendah)
                : '')
            .'. '.$deskripsi;

        return view('livewire.front.kategori', [
            'kategori' => $kategori,
            'produk' => $produk,
            'jumlah' => $jumlah,
            'deskripsi' => $deskripsi,
            // Data suka untuk seluruh kartu, satu kueri — bukan satu kueri per
            // kartu. Lihat ProductLike::propsUntuk().
            'suka' => ProductLike::propsUntuk(
                $produk->getCollection(),
                auth()->user(),
                session()->getId(),
            ),
        ])
            ->title($namaKategori.' · '.$toko->teks('site_name'))
            ->layoutData([
                'kanonikal' => route('front.category', $kategori->slug),
                'deskripsi' => $deskripsi,
                'ringkasanAi' => $ringkasan,

                // Remah kategori: mesin pencari memakainya untuk menampilkan
                // jalur, dan mesin jawaban memakainya untuk tahu posisi
                // halaman ini dalam struktur situs.
                'remah' => [
                    ['nama' => __('site.nav.home'), 'tautan' => route('front.home')],
                    ['nama' => __('site.nav.products'), 'tautan' => route('front.products.index')],
                    ['nama' => $namaKategori, 'tautan' => route('front.category', $kategori->slug)],
                ],

                'metaOg' => [
                    'tipe' => 'website',
                    'judul' => $namaKategori,
                    'deskripsi' => $deskripsi,
                    'gambar' => $kategori->image_path
                        ? url(ProductMedia::urlMedia($kategori->image_path))
                        : null,
                    'alt' => $namaKategori,
                ],
            ]);
    }

    private function hargaTerendah(Category $kategori): ?float
    {
        $nilai = Product::query()
            ->terbit()
            ->where('category_id', $kategori->id)
            ->selectRaw(
                '(select min(products.base_price_usd + coalesce(product_variants.price_adjustment_usd, 0))'
                .' from product_variants where product_variants.product_id = products.id'
                .' and product_variants.is_active = 1) as harga_min_usd'
            )
            ->value('harga_min_usd');

        return $nilai === null ? null : (float) $nilai;
    }
}
