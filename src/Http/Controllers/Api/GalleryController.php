<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Http\Controllers\Api;

use CWSPS154\MyGallery\Http\Controllers\Web\GalleryIndexController;
use CWSPS154\MyGallery\Http\Resources\GalleryData;
use CWSPS154\MyGallery\Models\Gallery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GalleryController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        // Query values may be arrays (?search[]=x); anything that is not a string is ignored.
        $query = fn (string $key): string => is_string($value = $request->query($key)) ? $value : '';

        $sort = in_array($query('sort'), GalleryIndexController::SORTS, true) ? $query('sort') : 'latest';

        $galleries = Gallery::query()
            ->public()
            ->withCard()
            ->when(in_array(strtolower($query('featured')), ['1', 'true'], true), fn ($q) => $q->where('is_featured', true))
            ->search($query('search'))
            ->inAlbum($query('album'))
            ->sorted($sort)
            ->paginate(self::perPage($request))
            ->withQueryString();

        return GalleryData::collection($galleries);
    }

    public function show(Gallery $gallery): GalleryData
    {
        abort_unless($gallery->isPublic(), 404);

        $gallery->load(['album', 'media', 'youtubeVideos']);

        return new GalleryData($gallery);
    }

    /**
     * ?per_page=N: an integer, at least 1 and at most api.per_page_max; anything else uses api.per_page.
     */
    public static function perPage(Request $request): int
    {
        $default = (int) config('my-gallery.api.per_page', 24);
        $max = max(1, (int) config('my-gallery.api.per_page_max', 50));
        $value = $request->query('per_page');

        $perPage = is_string($value) && filter_var($value, FILTER_VALIDATE_INT) !== false ? (int) $value : $default;

        return min(max($perPage, 1), $max);
    }
}
