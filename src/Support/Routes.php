<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Support;

use Illuminate\Support\Facades\Route;

class Routes
{
    /**
     * True when a registered route already uses the path (exactly, or as a prefix), or the path is empty.
     */
    public static function collides(string $path): bool
    {
        $path = trim($path, '/');

        if ($path === '') {
            return true;
        }

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $uri = trim($route->uri(), '/');

            if ($uri === $path || str_starts_with($uri, $path.'/')) {
                return true;
            }
        }

        return false;
    }
}
