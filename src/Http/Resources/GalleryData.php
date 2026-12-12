<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Http\Resources;

use CWSPS154\MyGallery\Models\Gallery;
use CWSPS154\MyGallery\Support\YouTube;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * A gallery card; GalleryData::detail() adds media, youtube and download_url (the controller must have loaded them).
 *
 * @mixin Gallery
 */
class GalleryData extends JsonResource
{
    private bool $detail = false;

    public static function detail(Gallery $gallery): static
    {
        $resource = new static($gallery);
        $resource->detail = true;

        return $resource;
    }

    public function toArray(Request $request): array
    {
        $data = [
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'date' => filled($this->date) ? Carbon::parse($this->date)->toDateString() : null,
            'is_featured' => (bool) $this->is_featured,
            'views_count' => (int) $this->views_count,
            'external' => (bool) $this->external,
            'external_url' => $this->externalUrl(),
            'cover_url' => $this->publicUrl($this->getFirstMedia('cover-collection'), 'cover'),
            'album' => $this->album ? ['slug' => $this->album->slug, 'name' => $this->album->name] : null,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];

        if (! $this->detail) {
            return $data;
        }

        $media = $this->external ? collect() : $this->getMedia('gallery-collection');
        $youtube = $this->external ? collect() : $this->youtubeVideos->filter(fn ($link) => YouTube::isValid($link->url))->values();

        return $data + [
            'media' => $media->map(fn ($item) => new GalleryMediaData($item, $this->resource))->values(),
            'youtube' => YouTubeLinkData::collection($youtube),
            // Task 12: the signed download URL when downloads are allowed for this gallery.
            'download_url' => null,
        ];
    }
}
