<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

namespace CWSPS154\MyGallery\Models;

use CWSPS154\MyGallery\Concerns\HasPublicVisibility;
use CWSPS154\MyGallery\Concerns\HasUniqueSlug;
use CWSPS154\MyGallery\Database\Factories\GalleryFactory;
use CWSPS154\MyGallery\Enums\PublishStatus;
use CWSPS154\MyGallery\Support\YouTube;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Gallery extends Model implements HasMedia
{
    use HasFactory;
    use HasPublicVisibility {
        scopePublic as protected scopeOwnPublic;
        isPublic as protected isOwnPublic;
    }
    use HasUniqueSlug;
    use InteractsWithMedia;

    public const DEFAULT_DATETIME_FORMAT = 'M-d-Y h:i:s A';

    public const GALLERY = 'gallery';

    public const VIEW_GALLERY = 'view-gallery';

    public const CREATE_GALLERY = 'create-gallery';

    public const EDIT_GALLERY = 'edit-gallery';

    public const DELETE_GALLERY = 'delete-gallery';

    public const DOWNLOAD_GALLERY = 'download-gallery';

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
        'slug',
        'album_id',
        'description',
        'status',
        'published_at',
        'is_featured',
        'featured_order',
        'watermark',
        'allow_download',
    ];

    protected $casts = [
        'external' => 'boolean',
        'show_date_in_title' => 'boolean',
        'title_invert' => 'boolean',
        'status' => PublishStatus::class,
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'featured_order' => 'integer',
        'watermark' => 'boolean',
        'allow_download' => 'boolean',
        'views_count' => 'integer',
    ];

    protected $attributes = [
        'status' => 'draft',
    ];

    protected static function newFactory(): GalleryFactory
    {
        return GalleryFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (self $gallery): void {
            $gallery->watermark ??= (bool) config('my-gallery.watermark.default', false);
            $gallery->allow_download ??= (bool) config('my-gallery.downloads.default', false);
        });
    }

    protected function slugSource(): ?string
    {
        return $this->title;
    }

    protected function slugFallbackPrefix(): string
    {
        return 'gallery';
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    /**
     * Public: published, not scheduled for later, and not inside a hidden album.
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->ownPublic()
                ->where(function (Builder $q): void {
                    $q->whereNull($q->qualifyColumn('album_id'))
                        ->orWhereHas('album', fn (Builder $album) => $album->public());
                });
        });
    }

    public function isPublic(): bool
    {
        return $this->isOwnPublic() && ($this->album === null || $this->album->isPublic());
    }

    /**
     * draft, scheduled (published with a future publish date) or published.
     */
    public function publishState(): string
    {
        if ($this->status !== PublishStatus::Published) {
            return 'draft';
        }

        return $this->published_at !== null && $this->published_at->isFuture() ? 'scheduled' : 'published';
    }

    public function scopePublishState(Builder $query, ?string $state): Builder
    {
        $status = $query->qualifyColumn('status');
        $publishedAt = $query->qualifyColumn('published_at');

        return match ($state) {
            'draft' => $query->where($status, PublishStatus::Draft->value),
            'scheduled' => $query->where($status, PublishStatus::Published->value)->where($publishedAt, '>', now()),
            'published' => $query->where($status, PublishStatus::Published->value)
                ->where(fn (Builder $q) => $q->whereNull($publishedAt)->orWhere($publishedAt, '<=', now())),
            default => $query,
        };
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term): void {
            $q->whereLike('title', "%{$term}%")
                ->orWhereLike('description', "%{$term}%");
        });
    }

    public function scopeSorted(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'oldest' => $query->orderBy('date')->orderBy('created_at'),
            'popular' => $query->orderByDesc('views_count')->orderByDesc('date'),
            'title' => $query->orderBy('title'),
            default => $query->orderByDesc('date')->orderByDesc('created_at'),
        };
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true)
            ->orderByRaw('featured_order is null')
            ->orderBy('featured_order')
            ->orderByDesc('date');
    }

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

    /**
     * Eager-load what a gallery card needs: the album and the cover media only.
     */
    public function scopeWithCard(Builder $query): Builder
    {
        return $query->with([
            'album',
            'media' => fn ($media) => $media->where('collection_name', 'cover-collection'),
        ]);
    }

    public function scopeInAlbum(Builder $query, ?string $albumSlug): Builder
    {
        $albumSlug = trim((string) $albumSlug);

        return $albumSlug === ''
            ? $query
            : $query->whereHas('album', fn (Builder $album) => $album->where('slug', $albumSlug));
    }

    /**
     * The external link, only when it is a plain http(s) URL (never javascript: or data:).
     */
    public function externalUrl(): ?string
    {
        if (! $this->external || ! is_string($this->url)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($this->url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $this->url : null;
    }

    /**
     * The conversion to use for public output ('' = the original file).
     * Sizes: thumb, preview, cover, original. Every public URL goes through here and publicUrl().
     */
    public function publicConversion(Media $media, string $size): string
    {
        if ($size === 'original') {
            return '';
        }

        return $media->hasGeneratedConversion($size) ? $size : '';
    }

    /**
     * Public URL of a media item at a size; the placeholder when there is no media
     * or no image to show (e.g. a video without a generated poster).
     */
    public function publicUrl(?Media $media, string $size): string
    {
        if ($media === null) {
            return self::placeholderUrl();
        }

        $conversion = $this->publicConversion($media, $size);

        if ($conversion === '' && $size !== 'original' && ! str_starts_with((string) $media->mime_type, 'image/')) {
            return self::placeholderUrl();
        }

        return $media->getUrl($conversion);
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
