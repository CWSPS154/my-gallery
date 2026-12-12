<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Concerns;

use Illuminate\Support\Str;

/**
 * Generates a unique slug on create from slugSource(); an existing or explicit slug is never changed.
 */
trait HasUniqueSlug
{
    abstract protected function slugSource(): ?string;

    abstract protected function slugFallbackPrefix(): string;

    public static function bootHasUniqueSlug(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->slug)) {
                $base = Str::slug((string) $model->slugSource());
                $model->slug = $base === '' ? null : $model->uniqueSlug($base);
            }
        });

        static::created(function (self $model): void {
            if (blank($model->slug)) {
                $model->forceFill(['slug' => $model->uniqueSlug($model->slugFallbackPrefix().'-'.$model->getKey())])->saveQuietly();
            }
        });
    }

    protected function uniqueSlug(string $base): string
    {
        $slug = $base;
        $i = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
