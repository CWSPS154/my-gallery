<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Http\Controllers\Web;

use CWSPS154\MyGallery\Models\Album;
use Illuminate\Contracts\View\View;

class AlbumShowController
{
    public function __invoke(Album $album): View
    {
        abort_unless($album->isPublic(), 404);

        return view('my-gallery::public.album', [
            'album' => $album,
            'galleries' => $album->galleries()
                ->public()
                ->withCard()
                ->sorted('latest')
                ->paginate((int) config('my-gallery.public.per_page', 24)),
        ]);
    }
}
