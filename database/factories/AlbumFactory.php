<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Database\Factories;

use CWSPS154\MyGallery\Enums\PublishStatus;
use CWSPS154\MyGallery\Models\Album;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Album>
 */
class AlbumFactory extends Factory
{
    protected $model = Album::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'status' => PublishStatus::Draft,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => PublishStatus::Draft]);
    }

    public function published(): static
    {
        return $this->state(['status' => PublishStatus::Published]);
    }
}
