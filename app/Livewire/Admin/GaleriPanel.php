<?php

namespace App\Livewire\Admin;

use App\Models\GalleryItem;
use App\Services\Gambar\PengecilGambar;
use App\Support\CacheKatalog;
use App\Support\GaleriAwal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;

/**
 * CRUD galeri mandiri.
 *
 * Galeri tidak lagi diambil dari produk; setiap foto punya judul, kategori,
 * deskripsi, alt, urutan, dan status aktif sendiri. Berkas diproses menjadi
 * turunan WebP (thumb/card/full/og) seperti media produk.
 */
#[Layout('layouts.admin')]
class GaleriPanel extends KomponenAdmin
{
    use WithFileUploads;

    public ?int $suntingId = null;

    public string $judul = '';

    public string $kategori = '';

    public string $deskripsi = '';

    public string $alt = '';

    public int $urutan = 0;

    public bool $aktif = true;

    public mixed $berkas = null;

    public ?string $pesan = null;

    public ?string $galat = null;

    public function sunting(int $id): void
    {
        $item = GalleryItem::query()->find($id);

        if ($item === null) {
            return;
        }

        $this->bersihkan();
        $this->suntingId = $item->id;
        $this->judul = $item->title;
        $this->kategori = (string) $item->category;
        $this->deskripsi = (string) $item->description;
        $this->alt = (string) $item->alt_text;
        $this->urutan = (int) $item->display_order;
        $this->aktif = (bool) $item->is_active;
    }

    public function batal(): void
    {
        $this->bersihkan();
        $this->suntingId = null;
    }

    public function simpan(PengecilGambar $pengecil): void
    {
        $this->galat = null;
        $this->pesan = null;

        $this->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'alt' => ['nullable', 'string', 'max:200'],
            'urutan' => ['integer', 'min:0', 'max:9999'],
            'aktif' => ['boolean'],
            'berkas' => ['nullable', 'image', 'mimes:jpeg,png,webp,avif', 'max:5120'],
        ]);

        $item = $this->suntingId !== null
            ? GalleryItem::query()->find($this->suntingId)
            : new GalleryItem;

        if ($item === null) {
            $this->galat = 'Gallery item not found.';
            $this->suntingId = null;

            return;
        }

        if (! $item->exists && $this->berkas === null) {
            $this->addError('berkas', 'An image is required for a new gallery item.');

            return;
        }

        if ($this->berkas !== null) {
            $namaDasar = 'galeri-'.($item->ulid ?: Str::lower((string) Str::ulid()));

            $hasil = $pengecil->proses(
                $this->berkas->getRealPath() ?: $this->berkas->getPathname(),
                'galeri',
                $namaDasar,
                lebarMaks: 1600,
            );

            if ($item->exists) {
                $lama = $item->semuaPath();
                $baru = array_values($hasil['paths']);
                $hapus = array_diff($lama, $baru);

                if ($hapus !== []) {
                    Storage::disk('public')->delete($hapus);
                }
            }

            $item->image_path = $hasil['paths']['full'];
            $item->thumb_path = $hasil['paths']['thumb'] ?? null;
            $item->card_path = $hasil['paths']['card'] ?? null;
            $item->og_path = $hasil['paths']['og'] ?? null;
            $item->width = $hasil['width'];
            $item->height = $hasil['height'];
        }

        $item->title = trim($this->judul);
        $item->category = trim($this->kategori) !== '' ? trim($this->kategori) : null;
        $item->description = trim($this->deskripsi) !== '' ? trim($this->deskripsi) : null;
        $item->alt_text = trim($this->alt) !== '' ? trim($this->alt) : null;
        $item->display_order = $this->urutan;
        $item->is_active = $this->aktif;

        if (! $item->exists) {
            $item->slug = GaleriAwal::slugUnik(
                Str::slug($item->title) ?: 'gallery-'.Str::lower(Str::random(8))
            );
        }

        $item->save();
        CacheKatalog::tandaiBerubah('galeri disimpan');

        $this->pesan = 'Gallery item saved.';
        $this->bersihkan();
        $this->suntingId = null;
    }

    public function hapus(int $id): void
    {
        $this->wajibKonfirmasiHapus();
        $item = GalleryItem::query()->find($id);

        if ($item === null) {
            return;
        }

        if ($item->semuaPath() !== []) {
            Storage::disk('public')->delete($item->semuaPath());
        }

        $item->delete();
        CacheKatalog::tandaiBerubah('galeri dihapus');

        if ($this->suntingId === $id) {
            $this->batal();
        }

        $this->pesan = 'Gallery item deleted.';
    }

    private function bersihkan(): void
    {
        $this->reset(['judul', 'kategori', 'deskripsi', 'alt', 'urutan', 'aktif', 'berkas', 'galat']);
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $galeri = GalleryItem::query()
            ->orderBy('display_order')
            ->orderByDesc('id')
            ->paginate(12);

        return view('livewire.admin.galeri', [
            'galeri' => $galeri,
            'jumlah' => GalleryItem::query()->count(),
            'jumlahAktif' => GalleryItem::query()->where('is_active', true)->count(),
            'sunting' => $this->suntingId !== null ? GalleryItem::query()->find($this->suntingId) : null,
        ])->layout('layouts.admin', ['judul' => 'Gallery', 'bagian' => __('site.admin.nav.situs')]);
    }
}
