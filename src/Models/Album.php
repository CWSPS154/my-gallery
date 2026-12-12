<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Models;

use CWSPS154\MyGallery\Concerns\HasPublicVisibility;
use CWSPS154\MyGallery\Concerns\HasUniqueSlug;
use CWSPS154\MyGallery\Database\Factories\AlbumFactory;
use CWSPS154\MyGallery\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Album extends Model implements HasMedia
{
    use HasFactory;
    use HasPublicVisibility;
    use HasUniqueSlug;
    use InteractsWithMedia;

    public const ALBUM = 'album';

    public const VIEW_ALBUM = 'view-album';

    public const CREATE_ALBUM = 'create-album';

    public const EDIT_ALBUM = 'edit-album';

    public const DELETE_ALBUM = 'delete-album';

    public const COVER_COLLECTION = 'album-cover';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'status',
        'published_at',
        'sort_order',
    ];

    protected $attributes = [
        'status' => 'draft',
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    protected static function newFactory(): AlbumFactory
    {
        return AlbumFactory::new();
    }

    protected function slugSource(): ?string
    {
        return $this->name;
    }

    protected function slugFallbackPrefix(): string
    {
        return 'album';
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COVER_COLLECTION)->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('cover')
            ->fit(Fit::Crop, 384, 384)
            ->format('webp')
            ->performOnCollections(self::COVER_COLLECTION);
    }

    /**
     * Own cover, else the cover of the newest public gallery that has one, else the placeholder.
     */
    public function coverUrl(string $size = 'cover'): string
    {
        if ($this->getFirstMedia(self::COVER_COLLECTION)) {
            return $this->getFirstMediaUrl(self::COVER_COLLECTION, $size);
        }

        $gallery = $this->galleries()
            ->public()
            ->whereHas('media', fn ($media) => $media->where('collection_name', 'cover-collection'))
            ->sorted('latest')
            ->first();

        return $gallery
            ? $gallery->getFirstMediaUrl('cover-collection', $size)
            : Gallery::placeholderUrl();
    }
}
