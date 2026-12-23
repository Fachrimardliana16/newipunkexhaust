<?php

namespace App\Livewire\Front;

use App\Models\Category;
use App\Models\Product;
use App\Services\Keranjang;
use App\Support\PembatasLaju;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Overlay pencarian. Hasil diambil dari server, bukan disaring di peramban,
 * supaya katalog besar tetap ringan.
 */
class Search extends Component
{
    public string $kata = '';

    #[On('buka-pencarian')]
    public function fokus(): void
    {
        $this->kata = '';
    }

    public function render(): View
    {
        $toko = Pengaturan::instance();

        $produk = collect();
        $kategori = collect();
        $dibatasi = false;

        if (mb_strlen(trim($this->kata)) >= 2) {
            $batas = (array) config('iksan.rate_limits.search', [30, 1]);
            $tunggu = PembatasLaju::terlaluCepat('search', (int) ($batas[0] ?? 30));

            if ($tunggu !== null) {
                $dibatasi = true;
            } else {
                PembatasLaju::hit('search', (int) ($batas[1] ?? 1));

                $produk = Product::query()
                    ->terbit()
                    ->cari($this->kata)
                    ->relevan($this->kata)
                    ->with(['media'])
                    ->take(5)
                    ->get();

                $kategori = Category::query()
                    ->aktif()
                    ->where('name_id', 'like', '%'.trim($this->kata).'%')
                    ->take(4)
                    ->get();
            }
        }

        return view('livewire.front.search', [
            'produk' => $produk,
            'kategori' => $kategori,
            'jumlahKeranjang' => app(Keranjang::class)->jumlahItem(),
            'dibatasi' => $dibatasi,
        ]);
    }
}
