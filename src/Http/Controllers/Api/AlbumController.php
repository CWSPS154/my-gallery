<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Http\Controllers\Api;

use CWSPS154\MyGallery\Http\Controllers\Api\Concerns\ResolvesPerPage;
use CWSPS154\MyGallery\Http\Resources\AlbumData;
use CWSPS154\MyGallery\Http\Resources\GalleryData;
use CWSPS154\MyGallery\Models\Album;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AlbumController
{
    use ResolvesPerPage;

    public function index(Request $request): AnonymousResourceCollection
    {
        return AlbumData::collection(
            Album::query()
                ->public()
                ->withCover()
                ->withCount(['galleries' => fn ($q) => $q->public()])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate($this->perPage($request))
                ->withQueryString()
        );
    }

    public function show(Request $request, Album $album): JsonResponse
    {
        abort_unless($album->isPublic(), 404);

        $album->loadCount(['galleries' => fn ($q) => $q->public()]);

        $galleries = $album->galleries()
            ->public()
            ->withCard()
            ->sorted('latest')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return (new AlbumData($album))
            ->additional(['galleries' => GalleryData::collection($galleries)->response($request)->getData(true)])
            ->response($request);
    }
}
