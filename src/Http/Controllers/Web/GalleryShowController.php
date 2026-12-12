<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Http\Controllers\Web;

use CWSPS154\MyGallery\Models\Gallery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class GalleryShowController
{
    public function __invoke(Gallery $gallery): View|RedirectResponse
    {
        abort_unless($gallery->isPublic(), 404);

        if ($gallery->external) {
            $url = $gallery->externalUrl();
            abort_if($url === null, 404);

            return redirect()->away($url);
        }

        $gallery->load(['album', 'media', 'youtubeVideos']);

        return view('my-gallery::public.show', ['gallery' => $gallery]);
    }
}
