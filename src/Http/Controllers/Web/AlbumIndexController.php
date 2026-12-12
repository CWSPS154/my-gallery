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

class AlbumIndexController
{
    public function __invoke(): View
    {
        return view('my-gallery::public.albums', [
            'albums' => Album::query()->public()->withCover()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
