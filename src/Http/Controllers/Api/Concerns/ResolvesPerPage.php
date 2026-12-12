<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Http\Controllers\Api\Concerns;

use Illuminate\Http\Request;

trait ResolvesPerPage
{
    /**
     * ?per_page=N: an integer from 1 to api.per_page_max; anything else (including 0 and arrays) uses api.per_page.
     */
    protected function perPage(Request $request): int
    {
        $default = (int) config('my-gallery.api.per_page', 24);
        $max = max(1, (int) config('my-gallery.api.per_page_max', 50));
        $value = $request->query('per_page');

        $perPage = is_string($value) && ($int = filter_var($value, FILTER_VALIDATE_INT)) !== false && $int >= 1 ? $int : $default;

        return min($perPage, $max);
    }
}
