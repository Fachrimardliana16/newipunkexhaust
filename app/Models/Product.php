<?php

namespace App\Models;

use App\Models\Concerns\PunyaUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use HasFactory, PunyaUlid;

    protected $fillable = [
        'category_id',
        'sku',
        'title_id',
        'title_en',
        'slug',
        'excerpt_id',
        'excerpt_en',
        'description_id',
        'description_en',
        'spesifikasi_json',
        'base_price',
        'base_price_usd',
        'weight_gram',
        'is_featured',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'base_price_usd' => 'decimal:2',
            'weight_gram' => 'integer',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'view_count' => 'integer',
            'sold_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    // ── Relasi ──────────────────────────────────────────────────────

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        // chaperone() memasang balik relasi product pada setiap varian yang
        // dimuat lewat produk ini.
        //
        // Tanpa itu, $variant->product pada hasil eager loading tetap dianggap
        // belum dimuat dan $variant->hargaAkhir() memicu satu kueri per varian —
        // tercatat 14 kueri untuk satu halaman beranda, semuanya mengambil baris
        // yang sama. chaperone() yang menutupnya, bukan pemanggilan with() di
        // setiap tempat, supaya tidak ada tempat yang terlupa.
        return $this->hasMany(ProductVariant::class)->chaperone();
    }

    /** @return HasMany<ProductMedia, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->orderBy('display_order');
    }

    /** @return HasOne<ProductMedia, $this> */
    public function primaryMedia(): HasOne
    {
        // chaperone() sama alasannya dengan variants(): tanpa itu, gambarUtama()
        // memicu satu kueri per produk meski relasi media sudah dimuat —
        // tercatat 8 kueri pada satu halaman beranda.
        return $this->hasOne(ProductMedia::class)->where('is_primary', true)->chaperone();
    }

    // ── Cakupan ─────────────────────────────────────────────────────

    public function scopeTerbit(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeUnggulan(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        if (blank($kata)) {
            return $query;
        }

        $kata = trim((string) $kata);

        // Setiap kata kunci wajib cocok (AND), bukan salah satu (OR).
        // Sebelumnya "manifold yaris" dikembalikan sebagai seluruh manifold
        // karena setiap kata dipisah menjadi syarat OR — hasilnya penuh barang
        // yang tidak diminta. Frasa utuh juga tidak lagi dijadikan syarat
        // terpisah: kata-katanya sudah diwajibkan satu per satu, dan urutan
        // kata yang berbeda ("yaris manifold") tetap menemukan produk yang sama.
        $istilah = collect(preg_split('/\s+/u', $kata) ?: [])
            ->map(fn (string $t): string => trim(preg_replace('/[%_\\\\]+/', ' ', $t) ?? ''))
            ->filter(fn (string $t): bool => mb_strlen($t) >= 2)
            ->unique()
            ->take(6)
            ->values();

        if ($istilah->isEmpty()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($istilah): void {
            foreach ($istilah as $satu) {
                // Pembeli berbahasa Inggris mencari "exhaust"; katalog lama
                // memakai judul "Knalpot". Padanan berlaku dua arah. Bentuk
                // jamak sederhana ("headers", "manifolds") juga menemukan
                // bentuk tunggalnya.
                $varian = collect([$satu, mb_strtolower($satu)])
                    ->flatMap(function (string $t): array {
                        $hasil = [$t];

                        if ($t === 'exhaust') {
                            $hasil[] = 'knalpot';
                        } elseif ($t === 'knalpot') {
                            $hasil[] = 'exhaust';
                        }

                        if (mb_strlen($t) > 3 && str_ends_with($t, 's')) {
                            $hasil[] = mb_substr($t, 0, -1);
                        }

                        return $hasil;
                    })
                    ->unique()
                    ->values();

                $q->where(function (Builder $grup) use ($varian): void {
                    foreach ($varian as $index => $satuVarian) {
                        // Judul, SKU, dan ringkasan tidak terenkripsi, jadi
                        // LIKE aman. excerpt_en ikut dicari: kolom itulah yang
                        // dibaca pembeli berbahasa Inggris.
                        //
                        // Karakter wildcard dibuang, bukan di-escape dengan
                        // backslash: SQLite tidak menganggap backslash sebagai
                        // escape tanpa klausa ESCAPE, sehingga "%" yang diketik
                        // pembeli berubah menjadi pencarian seluruh katalog.
                        $pola = '%'.$satuVarian.'%';

                        $cocok = function (Builder $sub) use ($pola): void {
                            $sub->where('title_id', 'like', $pola)
                                ->orWhere('title_en', 'like', $pola)
                                ->orWhere('sku', 'like', $pola)
                                ->orWhere('excerpt_id', 'like', $pola)
                                ->orWhere('excerpt_en', 'like', $pola);
                        };

                        $index === 0 ? $grup->where($cocok) : $grup->orWhere($cocok);
                    }
                });
            }
        });
    }

    /**
     * Urutkan hasil pencarian dari yang paling relevan.
     *
     * Kecocokan judul/SKU persis di atas, lalu judul berawalan frasa, judul
     * yang memuat frasa, SKU, dan terakhir kecocokan di ringkasan/kolom lain.
     * Dipakai hanya saat pengurutan bawaan (terbaru) sedang aktif; pilihan
     * urutan pembeli (harga, nama) tetap dihormati.
     */
    public function scopeRelevan(Builder $query, ?string $kata): Builder
    {
        $frasa = mb_strtolower(trim(preg_replace(
            '/\s+/u',
            ' ',
            preg_replace('/[%_\\\\]+/', ' ', trim((string) $kata)) ?? '',
        ) ?? ''));

        if (mb_strlen($frasa) < 2) {
            return $query;
        }

        $pola = '%'.$frasa.'%';

        return $query->orderByRaw(
            'CASE'
            .' WHEN LOWER(title_id) = ? OR LOWER(title_en) = ? OR LOWER(sku) = ? THEN 0'
            .' WHEN LOWER(title_id) LIKE ? OR LOWER(title_en) LIKE ? THEN 1'
            .' WHEN LOWER(title_id) LIKE ? OR LOWER(title_en) LIKE ? THEN 2'
            .' WHEN LOWER(sku) LIKE ? THEN 3'
            .' ELSE 4 END',
            [$frasa, $frasa, $frasa, $frasa.'%', $frasa.'%', $pola, $pola, $pola],
        );
    }

    /** Stok dapat dijual = stok fisik dikurangi yang ditahan pesanan berjalan. */
    public function scopeAdaStok(Builder $query): Builder
    {
        return $query->whereHas('variants', function (Builder $q): void {
            $q->where('is_active', true)
                ->whereColumn('stock_quantity', '>', 'reserved_quantity');
        });
    }

    // ── Turunan ─────────────────────────────────────────────────────

    public function judul(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'en' && filled($this->title_en)
            ? $this->title_en
            : $this->title_id;
    }

    /**
     * Deskripsi produk dalam bahasa yang diminta.
     *
     * Selalu mengembalikan teks. Kolom terjemahan boleh kosong — produk yang
     * baru dibuat draf belum punya deskripsi, dan deskripsi bahasa Inggris
     * sering tidak diisi. Sebelumnya nilai kosong diteruskan apa adanya,
     * sehingga deklarasi `string` ditabrak dan halaman detail produk gagal
     * total (500) untuk setiap produk yang deskripsinya kosong.
     */
    public function deskripsi(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $teks = $locale === 'en'
            ? ($this->description_en ?: $this->description_id)
            : ($this->description_id ?: $this->description_en);

        return $teks ?? '';
    }

    public function ringkasan(?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        return $locale === 'en' ? $this->excerpt_en : $this->excerpt_id;
    }

    /** Varian aktif termurah, dipakai untuk label "mulai dari". */
    public function varianTermurah(): ?ProductVariant
    {
        return $this->variants
            ->where('is_active', true)
            ->sortBy(fn (ProductVariant $v) => (float) $v->hargaAkhir())
            ->first();
    }

    public function hargaMulai(): float
    {
        $varian = $this->varianTermurah();

        return $varian ? (float) $varian->hargaAkhir() : (float) $this->base_price;
    }

    public function adaStok(): bool
    {
        return $this->variants
            ->where('is_active', true)
            ->contains(fn (ProductVariant $v) => $v->stokTersedia() > 0);
    }

    public function totalStok(): int
    {
        return (int) $this->variants
            ->where('is_active', true)
            ->sum(fn (ProductVariant $v) => $v->stokTersedia());
    }

    /**
     * Gambar utama kartu produk.
     *
     * Memakai koleksi media yang sudah dimuat bila tersedia.
     *
     * Relasi primaryMedia sengaja TIDAK diakses lebih dulu: ia relasi terpisah,
     * sehingga memuatnya butuh kueri sendiri per produk — tercatat 8 kueri pada
     * beranda dan 12 pada daftar produk, semuanya mengambil baris media yang
     * sudah ada di memori. Koleksi media hampir selalu ikut dimuat bersama
     * produk, jadi mencari di dalamnya selalu lebih murah.
     *
     * primaryMedia hanya dipakai sebagai jalan terakhir, ketika media belum
     * dimuat sama sekali.
     */
    public function gambarUtama(): ?ProductMedia
    {
        if ($this->relationLoaded('media')) {
            return $this->media->firstWhere('is_primary', true)
                ?? $this->media->firstWhere('type', 'image')
                ?? $this->media->first();
        }

        return $this->primaryMedia
            ?? $this->media->firstWhere('type', 'image')
            ?? $this->media->first();
    }

    /**
     * Spesifikasi teknis terurut (checklist F6-04).
     *
     * Disimpan sebagai JSON di satu kolom. Yang dikembalikan hanya baris yang
     * punya label: baris setengah terisi yang lolos dari panel admin tidak
     * boleh muncul sebagai garis kosong di halaman pembeli.
     *
     * @return array<int, array<string, string>>
     */
    public function spesifikasi(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        $mentah = json_decode((string) $this->spesifikasi_json, true);

        if (! is_array($mentah)) {
            return [];
        }

        $baris = [];

        foreach ($mentah as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($locale === 'en'
                ? ($item['label_en'] ?? '') ?: ($item['label_id'] ?? '')
                : ($item['label_id'] ?? '')));

            $nilai = trim((string) ($locale === 'en'
                ? ($item['nilai_en'] ?? '') ?: ($item['nilai_id'] ?? '')
                : ($item['nilai_id'] ?? '')));

            if ($label === '' || $nilai === '') {
                continue;
            }

            $baris[] = ['label' => $label, 'nilai' => $nilai];
        }

        return $baris;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
