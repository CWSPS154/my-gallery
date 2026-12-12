<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Concerns;

use CWSPS154\MyGallery\Models\Gallery;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The single place public media URLs come from (pages, SEO, API). Used by Gallery and Album.
 */
trait HasPublicMediaUrls
{
    /**
     * The conversion to use for public output ('' = the original file).
     * Sizes: thumb, preview, cover, original.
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
            return Gallery::placeholderUrl();
        }

        $conversion = $this->publicConversion($media, $size);

        if ($conversion === '' && $size !== 'original' && ! str_starts_with((string) $media->mime_type, 'image/')) {
            return Gallery::placeholderUrl();
        }

        return $media->getUrl($conversion);
    }
}
