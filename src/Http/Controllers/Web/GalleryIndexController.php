<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Http\Controllers\Web;

use CWSPS154\MyGallery\Models\Album;
use CWSPS154\MyGallery\Models\Gallery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class GalleryIndexController
{
    public const SORTS = ['latest', 'oldest', 'popular', 'title'];

    public function __invoke(Request $request): View
    {
        // Query values may be arrays (?search[]=x); anything that is not a string is ignored.
        $query = fn (string $key): string => is_string($value = $request->query($key)) ? $value : '';

        $search = $query('search');
        $album = $query('album');
        $sort = in_array($query('sort'), self::SORTS, true) ? $query('sort') : 'latest';

        $galleries = Gallery::query()
            ->public()
            ->withCard()
            ->search($search)
            ->inAlbum($album)
            ->sorted($sort)
            ->paginate((int) config('my-gallery.public.per_page', 24))
            ->withQueryString();

        return view('my-gallery::public.index', [
            'galleries' => $galleries,
            'albums' => Album::query()->public()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']),
            'search' => $search,
            'album' => $album,
            'sort' => $sort,
            'sorts' => self::SORTS,
            'showFeatured' => $search === '' && $album === '' && $galleries->onFirstPage(),
        ]);
    }
}
