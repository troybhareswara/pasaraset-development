<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Galeri listing (Property & Asset): koleksi "gallery" (foto, konversi WebP tanpa queue, foto pertama = cover),
 * "video" (maksimal 1 MP4) dan "video_poster" (sampul video, opsional). Tanpa ffmpeg: sampul tidak dibuat otomatis.
 */
trait HasListingGallery
{
    use InteractsWithMedia;

    public const MAX_PHOTOS = 7;

    /** Batas ukuran video (MB). Batas PHP/hPanel dan Livewire (config/livewire.php) harus ≥ nilai ini. */
    public const MAX_VIDEO_MB = 100;

    public const MAX_VIDEO_KB = self::MAX_VIDEO_MB * 1024;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('video')
            ->singleFile()
            ->acceptsMimeTypes(['video/mp4']);

        $this->addMediaCollection('video_poster')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::Crop, 640, 480)->format('webp')->nonQueued()->performOnCollections('gallery');
        $this->addMediaConversion('large')->fit(Fit::Max, 1600, 1600)->format('webp')->nonQueued()->performOnCollections('gallery');
        $this->addMediaConversion('og')->fit(Fit::Crop, 1200, 630)->format('webp')->nonQueued()->performOnCollections('gallery');
        $this->addMediaConversion('poster')->fit(Fit::Max, 1600, 1600)->format('webp')->nonQueued()->performOnCollections('video_poster');
    }

    /** Foto pertama (urutan order_column) = cover. */
    public function cover(): ?Media
    {
        return $this->getFirstMedia('gallery');
    }

    public function video(): ?Media
    {
        return $this->getFirstMedia('video');
    }

    public function hasVideo(): bool
    {
        return $this->video() !== null;
    }

    /** Sampul video: gambar sampul bila diunggah, selain itu cover listing (foto pertama). Null bila keduanya tidak ada. */
    public function videoPosterUrl(): ?string
    {
        return $this->getFirstMedia('video_poster')?->getUrl('poster') ?? $this->cover()?->getUrl('large');
    }

    /** JSON-LD VideoObject; null bila tidak ada video atau tidak ada gambar sampul untuk thumbnailUrl. */
    public function videoSchema(): ?array
    {
        $video = $this->video();
        $poster = $this->videoPosterUrl();

        return $video && $poster ? [
            '@context' => 'https://schema.org',
            '@type' => 'VideoObject',
            'name' => $this->displayTitle(),
            'description' => $this->displayDescriptionText(300),
            'thumbnailUrl' => $poster,
            'contentUrl' => $video->getUrl(),
            'uploadDate' => $video->created_at->toIso8601String(),
        ] : null;
    }
}
