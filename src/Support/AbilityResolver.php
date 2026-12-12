<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Support;

use Closure;
use CWSPS154\MyGallery\MyGalleryPlugin;
use CWSPS154\MyGallery\MyGalleryServiceProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Lazily evaluates the plugin abilities at check time (never at panel registration).
 */
class AbilityResolver
{
    /**
     * @param  Closure(MyGalleryPlugin): array{0: bool|Closure|string, 1: mixed}  $lookup  returns [ability, arguments]
     * @param  class-string<Model>  $modelClass
     */
    public static function allows(Closure $lookup, ?Model $record, string $modelClass): bool
    {
        $panel = Filament::getCurrentPanel();

        if (! $panel?->hasPlugin(MyGalleryServiceProvider::$name)) {
            return false;
        }

        [$ability, $arguments] = $lookup($panel->getPlugin(MyGalleryServiceProvider::$name));

        if (is_bool($ability)) {
            return $ability;
        }

        if ($ability instanceof Closure) {
            return app()->call($ability, ['record' => $record]) === true;
        }

        return Gate::allows($ability, $arguments ?? $record ?? $modelClass);
    }
}
