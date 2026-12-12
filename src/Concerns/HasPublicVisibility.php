<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Concerns;

use CWSPS154\MyGallery\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Own-columns visibility: status = published AND (published_at is null OR <= now).
 */
trait HasPublicVisibility
{
    public function scopePublic(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('status'), PublishStatus::Published->value)
            ->where(function (Builder $q) use ($query): void {
                $q->whereNull($query->qualifyColumn('published_at'))
                    ->orWhere($query->qualifyColumn('published_at'), '<=', now());
            });
    }

    public function isPublic(): bool
    {
        return $this->status === PublishStatus::Published
            && ($this->published_at === null || $this->published_at->lte(now()));
    }
}
