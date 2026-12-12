<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Support;

use Illuminate\Support\Facades\Route;
use RuntimeException;

class Routes
{
    public const NAME_PREFIX = 'my-gallery.';

    /**
     * True when a registered route already uses the path (exactly, or as a prefix), or the path is empty.
     * With $ignorePackageRoutes, the package's own public routes are not counted.
     */
    public static function collides(string $path, bool $ignorePackageRoutes = false): bool
    {
        $path = trim($path, '/');

        if ($path === '') {
            return true;
        }

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if ($ignorePackageRoutes && str_starts_with((string) $route->getName(), self::NAME_PREFIX)) {
                continue;
            }

            $uri = trim($route->uri(), '/');

            if ($uri === $path || str_starts_with($uri, $path.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Register the public pages under my-gallery.public.path. Does nothing while the path is not set.
     *
     * @throws RuntimeException when another route already uses the path
     */
    public static function registerPublic(): void
    {
        $path = trim((string) config('my-gallery.public.path'), '/');

        if ($path === '') {
            return;
        }

        if (self::collides($path, ignorePackageRoutes: true)) {
            throw new RuntimeException("my-gallery: the public path '{$path}' is already used by another route. Change MY_GALLERY_PATH.");
        }

        $group = Route::prefix($path)
            ->name(self::NAME_PREFIX)
            ->middleware((array) config('my-gallery.public.middleware', ['web']));

        if ($domain = config('my-gallery.public.domain')) {
            $group->domain($domain);
        }

        $group->group(__DIR__.'/../../routes/web.php');

        Route::getRoutes()->refreshNameLookups();
        Route::getRoutes()->refreshActionLookups();
    }

    public static function segment(string $page): string
    {
        return trim((string) config("my-gallery.public.segments.{$page}", $page), '/');
    }
}
