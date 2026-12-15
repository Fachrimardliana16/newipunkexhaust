<?php

namespace App\Livewire\Front;

use App\Models\Product;
use App\Models\ProductLike;
use App\Models\User;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Halaman "produk yang saya sukai": /products/liked.
 *
 * Bekerja untuk tamu maupun yang sudah masuk. Suka tamu dibaca lewat
 * session_id, suka akun lewat user_id — keduanya lewat kunci yang sama,
 * ProductLike::kunciPemilik(). Tamu yang masuk tidak kehilangan daftarnya
 * karena barisnya dipindahkan oleh GabungkanSukaTamu.
 *
 * Urutan daftar mengikuti kapan produk disukai, bukan kapan produk terbit.
 * Yang dicari pembeli di halaman ini adalah "yang barusan saya tandai",
 * bukan katalog terbaru. Subkueri mengambil waktu suka TERAKHIR per produk
 * supaya baris ganda (tamu + akun sebelum pemindahan) tidak membuat produk
 * muncul dua kali.
 */
class ProdukDisukai extends Component
{
    use WithPagination;

    public int $perHalaman = 12;

    /**
     * Produk yang batal disukai langsung keluar dari daftar.
     *
     * Render ulang terjadi otomatis setelah handler ini; yang perlu dijaga
     * hanya satu hal: bila produk terakhir di halaman terakhir dibatalkan,
     * paginate() menghasilkan halaman kosong dan pengunjung melihat "belum
     * ada produk" padahal sisa daftarnya ada di halaman sebelumnya.
     */
    #[On('suka-berubah')]
    public function sukaBerubah(bool $disukai): void
    {
        if ($disukai) {
            return;
        }

        $pengguna = auth()->user();
        $pengguna = $pengguna instanceof User ? $pengguna : null;
        $kunci = ProductLike::kunciPemilik($pengguna, session()->getId());

        $sisa = ProductLike::query()
            ->where($kunci)
            ->whereHas('product', fn ($q) => $q->terbit())
            ->count();

        $halamanTerakhir = max(1, (int) ceil($sisa / $this->perHalaman));

        if ($this->getPage() > $halamanTerakhir) {
            $this->resetPage();
        }
    }

    public function render(): View
    {
        $toko = Pengaturan::instance();

        $pengguna = auth()->user();
        $pengguna = $pengguna instanceof User ? $pengguna : null;
        $sesi = session()->getId();
        $kunci = ProductLike::kunciPemilik($pengguna, $sesi);

        $daftar = Product::query()
            ->terbit()
            // whereIn, bukan join: satu produk cukup muncul sekali walau
            // ada baris suka dari sesi dan dari akun sekaligus.
            ->whereIn('id', ProductLike::query()->select('product_id')->where($kunci))
            ->with(['media', 'variants', 'category'])
            ->orderByDesc(
                ProductLike::query()
                    ->select('created_at')
                    ->whereColumn('product_likes.product_id', 'products.id')
                    ->where($kunci)
                    ->latest()
                    ->limit(1)
            )
            ->paginate($this->perHalaman);

        return view('livewire.front.produk-disukai', [
            'daftar' => $daftar,
            // Satu kueri hitungan dan satu kueri status untuk semua kartu.
            'suka' => ProductLike::propsUntuk($daftar->getCollection(), $pengguna, $sesi),
        ])
            ->title(__('site.product.liked').' · '.$toko->teks('site_name'))
            ->layoutData([
                // Isinya bergantung pada sesi/akun pengunjung. Halaman pribadi
                // yang diindeks hanya menjadi duplikat katalog yang membingungkan.
                'tanpaIndeks' => true,
            ]);
    }
}
