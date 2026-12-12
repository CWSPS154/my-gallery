<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Http\Resources;

use CWSPS154\MyGallery\Models\Gallery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One media item of a gallery. $gallery builds every URL through publicUrl(), never getUrl().
 *
 * @mixin Media
 */
class GalleryMediaData extends JsonResource
{
    public function __construct($resource, private readonly Gallery $gallery)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $isVideo = str_starts_with((string) $this->mime_type, 'video/');

        return [
            'id' => $this->id,
            'type' => $isVideo ? 'video' : 'image',
            'caption' => $this->getCustomProperty('caption'),
            'alt' => $this->getCustomProperty('alt'),
            'mime_type' => $this->mime_type,
            'size' => (int) $this->size,
            'thumb' => $this->gallery->publicUrl($this->resource, 'thumb'),
            'preview' => $this->gallery->publicUrl($this->resource, 'preview'),
            // Task 13 picks the watermarked file here when the gallery is watermarked; until then the preview stands in for images.
            'original' => $this->gallery->publicUrl($this->resource, $isVideo ? 'original' : 'preview'),
        ];
    }
}
