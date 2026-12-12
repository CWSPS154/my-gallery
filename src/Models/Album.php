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
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Album extends Model implements HasMedia
{
    use HasFactory;
    use HasPublicVisibility;
    use HasUniqueSlug;
    use InteractsWithMedia;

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
}
