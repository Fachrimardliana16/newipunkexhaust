<?php

namespace App\Support;

use App\Models\GalleryItem;
use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Isi galeri awal dari foto utama produk yang sudah ada.
 *
 * Dipakai migrasi (untuk basis data yang sudah berisi produk) dan seeder
 * (untuk instalasi baru). Setelah dibuat, setiap item galeri berdiri sendiri —
 * mengubah/menghapus produk tidak lagi mengubah galeri.
 */
class GaleriAwal
{
    public static function isiDariProduk(): int
    {
        if (GalleryItem::query()->exists()) {
            return 0;
        }

        $produk = Product::query()
            ->terbit()
            ->with(['media', 'category'])
            ->orderBy('id')
            ->get();

        $dibuat = 0;
        $urutan = 0;

        foreach ($produk as $p) {
            $media = $p->media->sortBy('display_order')->sortByDesc('is_primary')->first();

            if ($media === null) {
                continue;
            }

            $judul = $p->judul('id') ?: $p->judul();
            $dasarSlug = Str::slug($judul) ?: 'gallery-'.$p->getKey();

            GalleryItem::query()->create([
                'slug' => self::slugUnik($dasarSlug),
                'title' => $judul,
                'category' => $p->category?->nama(),
                'description' => $p->ringkasan('id') ?: $p->ringkasan(),
                'image_path' => $media->path_full,
                'thumb_path' => $media->path_thumb,
                'card_path' => $media->path_card,
                'og_path' => $media->path_og,
                'width' => $media->width,
                'height' => $media->height,
                'alt_text' => $media->alt_text_id ?: $judul,
                'display_order' => ++$urutan,
                'is_active' => true,
            ]);

            $dibuat++;
        }

        return $dibuat;
    }

    public static function slugUnik(string $dasar, ?int $kecualiId = null): string
    {
        $slug = $dasar;
        $nomor = 2;

        while (GalleryItem::query()
            ->where('slug', $slug)
            ->when($kecualiId !== null, fn ($q) => $q->whereKeyNot($kecualiId))
            ->exists()) {
            $slug = $dasar.'-'.$nomor;
            $nomor++;
        }

        return $slug;
    }
}
