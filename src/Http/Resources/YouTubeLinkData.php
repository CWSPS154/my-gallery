<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Http\Resources;

use CWSPS154\MyGallery\Models\YouTubeLink;
use CWSPS154\MyGallery\Support\YouTube;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Everything is rebuilt from the video id, never the stored string. Callers skip invalid links.
 *
 * @mixin YouTubeLink
 */
class YouTubeLinkData extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'url' => YouTube::watchUrl($this->url),
            'embed_url' => YouTube::embedUrl($this->url),
            'thumbnail_url' => YouTube::thumbnailUrl($this->url),
        ];
    }
}
