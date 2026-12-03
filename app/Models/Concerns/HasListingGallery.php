<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Galeri foto listing (Property & Asset): koleksi "gallery", konversi WebP tanpa queue, foto pertama = cover. */
trait HasListingGallery
{
    use InteractsWithMedia;

    public const MAX_PHOTOS = 7;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::Crop, 640, 480)->format('webp')->nonQueued();
        $this->addMediaConversion('large')->fit(Fit::Max, 1600, 1600)->format('webp')->nonQueued();
        $this->addMediaConversion('og')->fit(Fit::Crop, 1200, 630)->format('webp')->nonQueued();
    }

    /** Foto pertama (urutan order_column) = cover. */
    public function cover(): ?Media
    {
        return $this->getFirstMedia('gallery');
    }
}
