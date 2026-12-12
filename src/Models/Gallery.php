<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

namespace CWSPS154\MyGallery\Models;

use CWSPS154\MyGallery\Support\YouTube;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Gallery extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const DEFAULT_DATETIME_FORMAT = 'M-d-Y h:i:s A';

    public const GALLERY = 'gallery';

    public const VIEW_GALLERY = 'view-gallery';

    public const CREATE_GALLERY = 'create-gallery';

    public const EDIT_GALLERY = 'edit-gallery';

    public const DELETE_GALLERY = 'delete-gallery';

    /**
     * @var string[]
     */
    protected $fillable = [
        'title',
        'date',
        'external',
        'show_date_in_title',
        'title_invert',
        'url',
    ];

    protected $casts = [
        'external' => 'boolean',
        'show_date_in_title' => 'boolean',
        'title_invert' => 'boolean',
    ];

    /**
     * Get Formated title
     */
    public function getFormatedTitleAttribute(): string
    {
        if ($this->show_date_in_title) {
            if ($this->title_invert) {
                return $this->date.' - '.$this->title;
            }

            return $this->title.' - '.$this->date;
        }

        return $this->title;
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 384, 384)
            ->format('webp')
            ->nonQueued();

        $this->addMediaConversion('preview')
            ->fit(Fit::Max, 1920, 1920)
            ->format('webp');

        $this->addMediaConversion('cover')
            ->fit(Fit::Crop, 384, 384)
            ->format('webp');

        $this->addMediaConversion('video-poster')
            ->fit(Fit::Max, 1920, 1920)
            ->extractVideoFrameAtSecond(1)
            ->format('webp')
            ->performOnCollections('gallery-collection');
    }

    /**
     * Register media collection.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover-collection')
            ->singleFile()
            ->useFallbackUrl(self::placeholderUrl())
            ->useFallbackPath(self::placeholderPath());

        $this->addMediaCollection('gallery-collection')
            ->useFallbackUrl(self::placeholderUrl())
            ->useFallbackPath(self::placeholderPath());
    }

    /**
     * Retrieve Youtube Video Links
     */
    public function youtubeVideos(): HasMany
    {
        return $this->hasMany(YouTubeLink::class, 'gallery_id', 'id');
    }

    public static function placeholderUrl(): string
    {
        return asset('vendor/my-gallery/placeholder.webp');
    }

    public static function placeholderPath(): string
    {
        return public_path('vendor/my-gallery/placeholder.webp');
    }

    /**
     * @deprecated Use {@see YouTube::embedUrl()}.
     */
    public static function convertToEmbedUrl(string $url): string
    {
        return YouTube::embedUrl($url) ?? $url;
    }

    /**
     * @deprecated Use {@see YouTube::thumbnailUrl()}.
     */
    public static function getYouTubeThumbnail(string $url): ?string
    {
        return YouTube::thumbnailUrl($url);
    }
}
