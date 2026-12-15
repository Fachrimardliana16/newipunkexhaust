<?php

namespace App\Models;

use App\Models\Concerns\PunyaUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GalleryItem extends Model
{
    use HasFactory, PunyaUlid;

    protected $fillable = [
        'ulid',
        'slug',
        'title',
        'category',
        'description',
        'image_path',
        'thumb_path',
        'card_path',
        'og_path',
        'width',
        'height',
        'alt_text',
        'display_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Rute publik memakai slug, bukan ULID/ID. */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return Builder<GalleryItem> */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderBy('display_order')
            ->orderByDesc('id');
    }

    public function url(string $varian = 'full'): ?string
    {
        $jalur = match ($varian) {
            'thumb' => $this->thumb_path ?: $this->image_path,
            'card' => $this->card_path ?: $this->image_path,
            'og' => $this->og_path ?: $this->image_path,
            default => $this->image_path,
        };

        return ProductMedia::urlMedia($jalur);
    }

    /** @return array<int, string> */
    public function semuaPath(): array
    {
        return array_values(array_filter([
            $this->image_path,
            $this->thumb_path,
            $this->card_path,
            $this->og_path,
        ]));
    }
}
