<?php

namespace App\Services;

use App\Enums\TipeKupon;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\ProductVariant;
use App\Support\HargaDolar;
use App\Support\PembatasLaju;
use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Keranjang.
 *
 * Keranjang tamu disimpan pada baris carts dengan session_id, bukan di sesi
 * PHP. Alasannya: satu jalur kode untuk tamu dan pengguna terautentikasi, dan
 * penggabungan saat login menjadi satu operasi UPDATE, bukan penyalinan antar
 * struktur data yang berbeda.
 */
class Keranjang
{
    public const KUNCI_SESI = 'iksan.keranjang';

    private ?Cart $cache = null;

    private bool $sudahDimuat = false;

    private ?int $jumlahCache = null;

    /** Keranjang milik pengguna saat ini, atau null bila belum ada isinya. */
    public function ambil(): ?Cart
    {
        if ($this->sudahDimuat) {
            return $this->cache;
        }

        $this->sudahDimuat = true;

        $this->cache = $this->query()->with([
            'items.product.media',
            'items.variant.product',
            'coupon',
        ])->first();

        return $this->cache;
    }

    /** Keranjang yang pasti ada. Dipakai saat menambah item. */
    public function ambilAtauBuat(): Cart
    {
        return $this->ambil() ?? $this->buat();
    }

    public function jumlahItem(): int
    {
        if ($this->jumlahCache !== null) {
            return $this->jumlahCache;
        }

        $cart = $this->ambil();

        return $this->jumlahCache = $cart === null
            ? 0
            : (int) $cart->items->sum('quantity');
    }

    /** @return Collection<int, CartItem> */
    public function items(): Collection
    {
        return $this->ambil()->items ?? collect();
    }

    public function subtotal(): float
    {
        return (float) $this->items()->sum(fn (CartItem $item) => $item->subtotal());
    }

    /**
     * Tambah varian ke keranjang. Jumlah dibatasi stok tersedia pada saat ini
     * juga, bukan hanya saat checkout, supaya keranjang tidak pernah menampilkan
     * jumlah yang tidak mungkin dipesan.
     *
     * @return int Jumlah akhir baris tersebut setelah ditambah.
     */
    public function tambah(ProductVariant $variant, int $jumlah = 1): int
    {
        // Batas 60 penambahan per menit per sesi (PRD 11.1).
        //
        // Dipasang di sini, bukan di setiap komponen Livewire, karena metode ini
        // adalah satu-satunya pintu masuk penambahan keranjang. Menaruhnya di
        // komponen berarti setiap jalur baru harus ingat menambahkannya sendiri.
        //
        // Tanpa batas ini, satu skrip dapat memenuhi keranjang dengan ratusan
        // baris, dan setiap baris menahan koneksi ke basis data saat checkout.
        $batas = (array) config('iksan.rate_limits.cart_add', [60, 1]);
        $maks = (int) ($batas[0] ?? 60);
        $tunggu = PembatasLaju::terlaluCepat('cart_add', $maks);

        if ($tunggu !== null) {
            throw ValidationException::withMessages([
                'keranjang' => 'Too many items added in a short time. Please wait a moment and try again.',
            ]);
        }

        PembatasLaju::hit('cart_add', (int) ($batas[1] ?? 1));

        $cart = $this->ambilAtauBuat();

        $baris = $cart->items()
            ->where('product_variant_id', $variant->id)
            ->first();

        $tersedia = $variant->stokTersedia();
        $diminta = max(1, $jumlah);
        $akhir = min($tersedia, ($baris->quantity ?? 0) + $diminta);

        if ($akhir <= 0) {
            return 0;
        }

        if ($baris) {
            $baris->update(['quantity' => $akhir]);
        } else {
            $cart->items()->create([
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->id,
                'quantity' => $akhir,
            ]);
        }

        // Perpanjang umur keranjang setiap kali dipakai. Keranjang yang
        // benar-benar ditinggalkan akan dibersihkan penjadwal setelah 30 hari.
        $cart->update(['expires_at' => now()->addDays(30)]);

        $this->segarkan();

        return $akhir;
    }

    public function perbarui(CartItem $item, int $jumlah): void
    {
        $maksimal = $item->stokMaksimal();
        $jumlah = max(1, min($maksimal, $jumlah));

        $item->update(['quantity' => $jumlah]);
        $this->segarkan();
    }

    public function hapus(CartItem $item): void
    {
        $item->delete();
        $this->segarkan();
    }

    public function kosongkan(): void
    {
        $cart = $this->ambil();

        if ($cart) {
            $cart->items()->delete();
            $cart->update(['coupon_id' => null]);
        }

        $this->segarkan();
    }

    public function terapkanKupon(?Coupon $coupon): void
    {
        $this->ambilAtauBuat()->update(['coupon_id' => $coupon?->id]);
        $this->segarkan();
    }

    /**
     * Catatan pembeli untuk pesanannya (checklist F7-03).
     *
     * Disimpan di keranjang, bukan di sesi: keranjang tamu bertahan melewati
     * penutupan peramban, dan catatan yang ditulis di halaman keranjang
     * seharusnya ikut bertahan sama lama.
     */
    public function simpanCatatan(?string $catatan): void
    {
        $bersih = trim((string) $catatan);

        $this->ambilAtauBuat()->update(['note' => $bersih === '' ? null : mb_substr($bersih, 0, 500)]);
        $this->segarkan();
    }

    public function catatan(): string
    {
        return (string) ($this->ambil()->note ?? '');
    }

    /**
     * Subtotal keranjang dalam dolar.
     *
     * Dipakai untuk memeriksa syarat kupon: min_spend kupon tersimpan dalam
     * rupiah dan diterjemahkan oleh alasanTidakSah(), jadi subtotal yang
     * dibandingkan HARUS dolar. Memakai subtotal() (rupiah) di sini membuat
     * kupon "minimal Rp 10.000.000" lolos untuk keranjang $250.
     *
     * Sengaja tidak memanggil ringkasan(): ringkasan() memanggil kupon(),
     * yang memanggil metode ini — itu lingkaran tanpa ujung.
     */
    private function subtotalDolar(): float
    {
        $jumlah = 0.0;

        foreach ($this->items() as $item) {
            $jumlah += HargaDolar::dariVarian($item->variant) * $item->quantity;
        }

        return round($jumlah, 2);
    }

    public function kupon(): ?Coupon
    {
        $coupon = $this->ambil()?->coupon;

        if ($coupon === null) {
            return null;
        }

        // Kupon yang sudah tidak berlaku tidak boleh tetap menempel.
        return $coupon->alasanTidakSah($this->subtotalDolar()) === null ? $coupon : null;
    }

    /**
     * Periksa ulang stok setiap kali keranjang dibuka.
     *
     * Keranjang dapat memuat jumlah yang sudah tidak tersedia karena pembelian
     * lain. Baris yang stoknya habis dihapus, yang berkurang disesuaikan.
     *
     * @return array<int, array{jenis: string, nama: string, jumlah?: int}>
     */
    public function periksaStok(): array
    {
        $catatan = [];

        foreach ($this->items() as $item) {
            $tersedia = $item->stokMaksimal();

            if ($tersedia <= 0) {
                $catatan[] = ['jenis' => 'habis', 'nama' => $item->product?->judul() ?? 'Produk'];
                $item->delete();

                continue;
            }

            if ($item->quantity > $tersedia) {
                $item->update(['quantity' => $tersedia]);
                $catatan[] = [
                    'jenis' => 'dikurangi',
                    'nama' => $item->product?->judul() ?? 'Produk',
                    'jumlah' => $tersedia,
                ];
            }
        }

        if ($catatan !== []) {
            $this->segarkan();
        }

        return $catatan;
    }

    // ── Internal ────────────────────────────────────────────────────

    /** @return Builder<Cart> */
    private function query()
    {
        $userId = auth()->id();

        return Cart::query()->when(
            $userId !== null,
            fn ($q) => $q->where('user_id', $userId),
            fn ($q) => $q->whereNull('user_id')->where('session_id', session()->getId()),
        );
    }

    private function buat(): Cart
    {
        try {
            $cart = DB::transaction(fn (): Cart => Cart::query()->create([
                'user_id' => auth()->id(),
                'session_id' => auth()->check() ? null : session()->getId(),
                'expires_at' => now()->addDays(30),
            ]));
        } catch (UniqueConstraintViolationException) {
            // Request paralel sudah membuat keranjang untuk pemilik yang sama.
            // Pakai baris yang menang, jangan gagalkan permintaan pengguna.
            $cart = $this->query()->first();

            if ($cart === null) {
                throw new \RuntimeException('Cart could not be loaded after a concurrent create.');
            }
        }

        $this->segarkan();

        return $cart;
    }

    private function segarkan(): void
    {
        $this->cache = null;
        $this->sudahDimuat = false;
        $this->jumlahCache = null;
    }

    /**
     * Ringkasan biaya. Satu tempat, dipakai keranjang dan checkout.
     *
     * ── DIHITUNG DALAM DOLAR ────────────────────────────────────────────
     * Pasarnya luar negeri dan seluruh situs menulis harga dalam dolar, jadi
     * ringkasan ini menghitung dolar — bukan rupiah yang dikonversi belakangan.
     *
     * Bedanya bukan kosmetik. Bila subtotal dan ongkir dihitung dalam rupiah
     * lalu dibagi kurs, kupon yang berbunyi "minimal belanja Rp 500.000"
     * dibandingkan dengan subtotal rupiah, sedangkan batas ongkir dan
     * pembulatan bekerja pada skala yang berbeda. Angka yang tampil akhirnya
     * tidak sama dengan angka yang ditagih. Di sini semua pihak berada di
     * skala yang sama: harga varian, ongkir, pajak, dan nilai kupon.
     *
     * Nilai rupiah tetap menjadi sumber kebenaran untuk HARGA PRODUK (lewat
     * `base_price_usd` yang disalin dari kurs), tetapi perhitungan pesanan
     * berjalan penuh dalam dolar supaya konsisten dengan yang dibaca pembeli.
     */
    public function ringkasan(bool $sertakanOngkir = true): array
    {
        return $this->biaya($this->subtotalDolar(), $sertakanOngkir ? null : 0.0);
    }

    /**
     * Hitung diskon, ongkir, pajak, dan total dari subtotal tertentu.
     *
     * Satu-satunya tempat aturan biaya hidup. Keranjang memakai subtotal dari
     * item yang tampil; checkout memakai subtotal yang dihitung ulang dari
     * harga varian terbaru. Keduanya harus melewati rumus yang sama, kalau
     * tidak perubahan aturan pajak/ongkir/kupon dapat membuat angka keranjang
     * berbeda dari angka yang ditagih.
     *
     * @param  float|null  $ongkirPaksa  Null berarti tarif domestik dari
     *                                   pengaturan; 0.0 dipakai pesanan
     *                                   internasional yang ongkirnya belum
     *                                   ditetapkan admin.
     * @return array{item: int, subtotal: float, diskon: float, ongkir: float, pajak: float, total: float, kupon: Coupon|null}
     */
    public function biaya(float $subtotal, ?float $ongkirPaksa = null): array
    {
        $kupon = $this->kupon();
        $ongkir = $ongkirPaksa ?? (HargaDolar::dariRupiah(
            Pengaturan::instance()->angka('shipping_flat_rate', 0),
        ) ?? 0.0);
        $persenPajak = (float) Pengaturan::instance()->angka('tax_percent', 0);

        // Kupon diterjemahkan ke dolar lebih dulu (lihat catatan di
        // HargaDolar): ambang minimal, nilai nominal, dan batas potongannya
        // semuanya tersimpan dalam rupiah.
        $potonganBelanja = $kupon === null ? 0.0 : HargaDolar::kuponPotongan($kupon, $subtotal, $ongkir);
        $potonganOngkir = $kupon?->potonganOngkir($subtotal, $ongkir) ?? 0.0;

        // Gratis ongkir dihitung dari skala dolar yang sama, tetapi tetap
        // tunduk pada batas `max_discount` milik kupon. Tanpa batas itu,
        // kupon "gratis ongkir maksimal $10" menggratiskan ongkir berapa pun.
        if ($kupon !== null && $kupon->type === TipeKupon::GratisOngkir) {
            $maks = HargaDolar::kuponMaks($kupon);
            $potonganOngkir = $maks === null ? $ongkir : min($ongkir, $maks);
        }

        $dasarPajak = max(0.0, $subtotal - $potonganBelanja);
        $pajak = round($dasarPajak * ($persenPajak / 100), 2);
        $ongkirAkhir = max(0.0, $ongkir - $potonganOngkir);

        return [
            'item' => $this->jumlahItem(),
            'subtotal' => round($subtotal, 2),
            'diskon' => round($potonganBelanja, 2),
            'ongkir' => round($ongkirAkhir, 2),
            'pajak' => $pajak,
            'total' => round(max(0.0, $dasarPajak + $pajak + $ongkirAkhir), 2),
            'kupon' => $kupon,
        ];
    }

    /** Hanya untuk test dan seeder. */
    public function lupakan(): void
    {
        $this->segarkan();
    }
}
